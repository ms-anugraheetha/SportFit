<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\TotalChangedException;
use App\Mail\NewOrderStaffMail;
use App\Mail\OrderPlacedMail;
use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Support\DeliveryFee;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Services\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(private CartService $carts, private OrderService $orders, private PaymentManager $payments)
    {
    }

    /**
     * Turn the current cart into an order (cash on delivery or online payment).
     *
     * Safe to repeat: the same idempotency key always returns the same order, so a double click,
     * refresh or retry can never create two orders. Stock is reserved here under row locks.
     *
     * @param  array  $data  validated checkout fields (name, phone, email, area_id, block, street, ...)
     */
    public function placeOrder(array $data, string $idempotencyKey, ?User $user = null): Order
    {
        if ($existing = Order::where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }

        try {
            $order = $this->createOrder($data, $idempotencyKey, $user);
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent request with the same key won the race: hand back its order.
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if (! $existing) {
                throw $e;
            }

            return $existing;
        }

        // Online orders wait for payment; their emails go out once the payment is confirmed.
        // A repeated submit gets the first order back, whose emails were already sent.
        if ($order->wasRecentlyCreated && $order->order_status === OrderStatus::Confirmed) {
            $this->sendPlacedEmails($order);
        }

        return $order;
    }

    private function createOrder(array $data, string $idempotencyKey, ?User $user): Order
    {
        return DB::transaction(function () use ($data, $idempotencyKey, $user) {
            // One checkout at a time per cart: a second tab waits here and then finds the cart empty.
            $cart = $this->carts->current();
            $cart = $cart ? Cart::whereKey($cart->id)->lockForUpdate()->first() : null;

            // The same submit may have finished while this one waited for the cart.
            if ($existing = Order::where('idempotency_key', $idempotencyKey)->first()) {
                return $existing;
            }

            $items = $this->carts->items($cart);

            if ($items->isEmpty()) {
                throw new CheckoutException(__('Your cart is empty.'));
            }

            $area = Area::active()->find($data['area_id'] ?? null);
            if (! $area) {
                throw new CheckoutException(__('Please choose a delivery area.'));
            }

            // Lock the variants in id order, then re-check availability against the locked rows.
            $locked = $this->orders->lockVariants($items);

            foreach ($items as $item) {
                /** @var ProductVariant|null $variant  null when it was deleted */
                $variant = $locked->get($item->product_variant_id);
                $variant?->setRelation('product', $item->productVariant->product);
                // Added up per variation, in case an older cart still holds it on two lines.
                $wanted = $items->where('product_variant_id', $item->product_variant_id)->sum('quantity');

                if (! $variant || ! $this->carts->isPurchasable($variant) || $wanted > $variant->available_quantity) {
                    throw new CheckoutException(__('Sorry, :name is no longer available in the quantity you chose. Please review your cart.', [
                        'name' => $item->productVariant->product->localized('name'),
                    ]));
                }
            }

            $method = $data['payment_method'] ?? 'cod';
            if (! in_array($method, $this->payments->methods(), true)) {
                throw new CheckoutException(__('This way to pay is not available. Please choose another one.'));
            }
            $online = $method === 'online';
            $gateway = $online ? $this->payments->gateway() : null;

            $subtotal = $items->sum(fn ($i) => $locked[$i->product_variant_id]->price_minor * $i->quantity);
            $fee = DeliveryFee::for($area, $subtotal);

            if (isset($data['seen_total']) && (int) $data['seen_total'] !== $subtotal + $fee) {
                throw new TotalChangedException(__('The total of your order has changed. Please check it, then place your order.'));
            }

            $order = Order::create([
                'order_number' => $this->newOrderNumber(),
                'access_token' => Str::random(40),
                'idempotency_key' => $idempotencyKey,
                'user_id' => $user?->id,
                'email' => $data['email'],
                'locale' => app()->getLocale(),
                'currency' => config('sportfit.currency.code'),
                'area_id' => $area->id,
                'subtotal_minor' => $subtotal,
                'shipping_fee_minor' => $fee,
                'total_minor' => $subtotal + $fee,
                'shipping_full_name' => $data['full_name'],
                'shipping_phone' => $data['phone'],
                'shipping_block' => $data['block'],
                'shipping_address_line_1' => $data['street'],
                'shipping_address_line_2' => $data['building'],
                'shipping_landmark' => $data['landmark'] ?? null,
                'shipping_city' => $area->name,
                'shipping_state' => $area->governorate,
                'shipping_country' => 'Kuwait',
                'payment_status' => 'pending',
                // Cash on delivery starts Confirmed; online orders wait for payment while stock is held.
                'order_status' => $online ? OrderStatus::PendingPayment : OrderStatus::Confirmed,
                'hold_expires_at' => $online ? now()->addMinutes(config('sportfit.payments.hold_minutes')) : null,
                'stock_status' => 'reserved',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $variant = $locked[$item->product_variant_id];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $item->productVariant->product->name,
                    'variant_label' => $this->englishLabel($item->productVariant),
                    'unit_price_minor' => $variant->price_minor,
                    'quantity' => $item->quantity,
                    'total_price_minor' => $variant->price_minor * $item->quantity,
                ]);

                $variant->increment('reserved_quantity', $item->quantity);
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $online ? 'online' : 'cod',
                'gateway' => $gateway?->name(),
                'gateway_order_id' => $online ? $order->order_number : null,
                'amount_minor' => $order->total_minor,
                'currency' => $order->currency,
                'status' => 'pending',
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $order->order_status->value,
                'changed_by' => $user?->id,
                'notes' => $online ? 'Order placed, waiting for online payment' : 'Order placed (cash on delivery)',
                'created_at' => now(),
            ]);

            $cart->items()->delete();

            return $order;
        });
    }

    /** SPF-XXXXXXXX, checked against existing orders so a rare clash never fails a checkout. */
    private function newOrderNumber(): string
    {
        do {
            $number = 'SPF-'.strtoupper(Str::random(8));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /** Customer confirmation + staff alert, queued so checkout never waits on email. */
    public function sendPlacedEmails(Order $order): void
    {
        Mail::to($order->email)->queue((new OrderPlacedMail($order))->locale($order->locale));

        $staff = Setting::staffEmail();

        if ($staff) {
            Mail::to($staff)->queue(new NewOrderStaffMail($order));
        }
    }

    /** Order lines keep an English label so staff always read the same text. */
    private function englishLabel(ProductVariant $variant): string
    {
        $current = app()->getLocale();
        app()->setLocale('en');
        try {
            return $variant->label;
        } finally {
            app()->setLocale($current);
        }
    }
}
