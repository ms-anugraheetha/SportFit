<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Mail\PaymentAttentionMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Setting;
use App\Services\Payments\GatewayEvent;
use App\Services\Payments\PaymentManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Online payments: starting a payment, applying gateway results exactly once, and giving up on
 * unpaid orders when their stock hold runs out. Every gateway result goes through handleEvent(),
 * whether it came from a webhook, the customer's return, or the reconcile job.
 */
class PaymentService
{
    public function __construct(
        private PaymentManager $manager,
        private CheckoutService $checkout,
        private OrderService $orders,
    ) {
    }

    /** URL of the gateway's payment page for this order. */
    public function start(Order $order): string
    {
        $gateway = $this->manager->gateway();
        $payment = $order->payment;

        if (! $gateway || ! $payment || $payment->payment_method !== 'online') {
            throw new CheckoutException(__('Online payment is not available.'));
        }

        if ($order->order_status !== OrderStatus::PendingPayment || $payment->status === 'paid') {
            throw new CheckoutException(__('This order does not need a payment.'));
        }

        if ($order->hold_expires_at && $order->hold_expires_at->isPast()) {
            throw new CheckoutException(__('The payment time for this order has run out. Please place the order again.'));
        }

        if ($payment->status === 'failed') {
            $payment->update(['status' => 'pending']);
        }

        return $gateway->createSession(
            $order,
            $payment,
            route('orders.show', ['locale' => $order->locale, 'token' => $order->access_token]),
        )->url;
    }

    /**
     * Apply one gateway result. Safe to repeat: the same event id is stored once (unique constraint)
     * and a payment is confirmed once. Returns paid | paid_late | failed | duplicate | mismatch | unknown | ignored.
     */
    public function handleEvent(GatewayEvent $event): string
    {
        $payment = Payment::where('gateway_order_id', $event->reference)->first();

        if (! $payment) {
            return 'unknown';
        }

        try {
            [$result, $order] = DB::transaction(fn () => $this->apply($event, $payment->id));
        } catch (UniqueConstraintViolationException) {
            return 'duplicate';
        }

        if ($result === 'paid' && $order->wasChanged('order_status')) {
            $this->checkout->sendPlacedEmails($order);
        }

        if ($result === 'paid_late' || $result === 'mismatch') {
            if ($staff = Setting::staffEmail()) {
                Mail::to($staff)->queue(new PaymentAttentionMail($order, $result));
            }
        }

        return $result;
    }

    /** @return array{0: string, 1: Order} */
    private function apply(GatewayEvent $event, int $paymentId): array
    {
        $payment = Payment::lockForUpdate()->findOrFail($paymentId);
        $order = Order::lockForUpdate()->findOrFail($payment->order_id);

        // The unique gateway_event_id makes a repeated event fail right here.
        $transaction = new PaymentTransaction([
            'payment_id' => $payment->id,
            'transaction_type' => 'payment_event',
            'gateway_transaction_id' => $event->gatewayPaymentId,
            'gateway_event_id' => $event->id,
            'amount_minor' => $event->amountMinor ?? $payment->amount_minor,
            'response_code' => $event->status,
            'gateway_response' => json_encode($event->raw),
        ]);
        $transaction->created_at = now();
        $transaction->save();

        if ($event->status === 'failed') {
            if ($payment->status === 'pending') {
                $payment->update(['status' => 'failed']);
            }

            return ['failed', $order];
        }

        if ($event->status !== 'paid') {
            return ['ignored', $order];
        }

        if ($event->amountMinor !== null && $event->amountMinor !== (int) $payment->amount_minor) {
            $transaction->update(['response_message' => 'Amount does not match the order total']);
            $this->note($order, 'Payment of '.$event->amountMinor.' fils reported but the order total is '.$payment->amount_minor.'. Check manually.');

            return ['mismatch', $order];
        }

        if ($payment->status === 'paid') {
            return ['duplicate', $order];
        }

        $payment->update(['status' => 'paid', 'paid_at' => now(), 'gateway_payment_id' => $event->gatewayPaymentId]);
        $order->payment_status = 'paid';

        if ($order->order_status === OrderStatus::PendingPayment) {
            $order->order_status = OrderStatus::Confirmed;
            $order->hold_expires_at = null;
            $order->save();
            OrderStatusHistory::create([
                'order_id' => $order->id, 'status' => OrderStatus::Confirmed->value,
                'notes' => 'Online payment received', 'created_at' => now(),
            ]);

            return ['paid', $order];
        }

        $order->save();

        if ($order->order_status === OrderStatus::Cancelled) {
            // Money arrived after the hold expired and the stock was released: a person must decide.
            $this->note($order, 'Payment received after the order was cancelled. Refund the customer or re-create the order manually.');

            return ['paid_late', $order];
        }

        return ['paid', $order];
    }

    private function note(Order $order, string $text): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id, 'status' => $order->order_status->value,
            'notes' => $text, 'created_at' => now(),
        ]);
    }

    /** Ask the gateway about one order and apply the answer. Never throws. */
    public function reconcileOrder(Order $order): ?string
    {
        $gateway = $this->manager->gateway();
        $payment = $order->payment;

        if (! $gateway || ! $payment || $payment->payment_method !== 'online' || $payment->status === 'paid') {
            return null;
        }

        try {
            $event = $gateway->fetchStatus($payment);

            return $event ? $this->handleEvent($event) : null;
        } catch (Throwable $e) {
            Log::warning('Payment reconcile failed for '.$order->order_number.': '.$e->getMessage());
            report($e);

            return null;
        }
    }

    /** Pending online orders: pick up payments whose webhook never arrived. */
    public function reconcile(): int
    {
        $count = 0;

        $orders = Order::where('order_status', OrderStatus::PendingPayment->value)
            ->where('created_at', '<', now()->subMinute())
            ->with('payment')->get();

        foreach ($orders as $order) {
            if (in_array($this->reconcileOrder($order), ['paid', 'paid_late', 'failed'], true)) {
                $count++;
            }
        }

        return $count;
    }

    /** Cancel unpaid online orders whose hold has run out and give their stock back. */
    public function expireHolds(): int
    {
        $count = 0;

        $orders = Order::where('order_status', OrderStatus::PendingPayment->value)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now())
            ->with('payment')->get();

        foreach ($orders as $order) {
            // Last chance: the customer may have paid and the webhook is just late.
            $this->reconcileOrder($order);
            $order->refresh();

            if ($order->order_status !== OrderStatus::PendingPayment) {
                continue;
            }

            if ($this->orders->changeStatus($order, OrderStatus::Cancelled, null, 'Payment not completed within the hold time')) {
                $order->payment?->update(['status' => 'expired']);
                $count++;
            }
        }

        return $count;
    }
}
