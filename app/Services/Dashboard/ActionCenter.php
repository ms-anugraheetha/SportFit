<?php

namespace App\Services\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Review;

/** Things that need a person to act, each with a count and (for exceptions) the first few orders. */
class ActionCenter
{
    /** @return array{to_process:int,to_ship:int,awaiting_payment:int} */
    public function orderQueues(): array
    {
        $counts = Order::query()->whereIn('order_status', [
            OrderStatus::Confirmed->value, OrderStatus::Processing->value, OrderStatus::PendingPayment->value,
        ])->selectRaw('order_status as status, count(*) as total')->groupBy('order_status')->pluck('total', 'status');

        return [
            'to_process' => (int) ($counts[OrderStatus::Confirmed->value] ?? 0),        // paid or COD, not yet picked up by staff
            'to_ship' => (int) ($counts[OrderStatus::Processing->value] ?? 0),          // being prepared, ready to hand to the courier
            'awaiting_payment' => (int) ($counts[OrderStatus::PendingPayment->value] ?? 0), // online orders inside their payment hold
        ];
    }

    public function pendingReviews(): int
    {
        return Review::where('status', 'pending')->count();
    }

    /** @return array{new:int,quotes:int} */
    public function enquiries(): array
    {
        return [
            'new' => Enquiry::where('status', 'new')->count(),
            'quotes' => Enquiry::where('type', 'quote')->whereIn('status', ['new', 'contacted'])->count(),
        ];
    }

    /** The newest orders, whatever their status. */
    public function latestOrders(int $limit = 5): \Illuminate\Support\Collection
    {
        return Order::query()->latest('id')->limit($limit)
            ->get(['id', 'order_number', 'shipping_full_name', 'total_minor', 'order_status', 'created_at']);
    }

    /**
     * Orders that look wrong or stuck, using only recorded data:
     *  - paid_cancelled: an online payment was received but the order is cancelled, so a manual refund is due;
     *  - cash_unrecorded: a cash-on-delivery order is Delivered but the cash has not been recorded as received;
     *  - stale: Confirmed for longer than sportfit.stale_order_hours without moving to Processing.
     * @return array<string, array{count:int,orders:\Illuminate\Support\Collection}>
     */
    public function exceptions(): array
    {
        $paidCancelled = Order::query()->where('order_status', OrderStatus::Cancelled->value)
            ->whereHas('payment', fn ($p) => $p->where('status', 'paid'));

        $cashUnrecorded = Order::query()->where('order_status', OrderStatus::Delivered->value)
            ->whereHas('payment', fn ($p) => $p->where('payment_method', 'cod')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'paid')));

        $stale = Order::query()->where('order_status', OrderStatus::Confirmed->value)
            ->where('created_at', '<', now()->subHours((int) config('sportfit.stale_order_hours', 24)));

        return [
            'paid_cancelled' => $this->summarise($paidCancelled, 'id'),
            'cash_unrecorded' => $this->summarise($cashUnrecorded, 'delivered_at'),
            'stale' => $this->summarise($stale, 'created_at', 'asc'),
        ];
    }

    private function summarise($query, string $orderBy, string $direction = 'desc'): array
    {
        return [
            'count' => (clone $query)->count(),
            'orders' => (clone $query)->orderBy($orderBy, $direction)->limit(5)->get(['id', 'order_number', 'total_minor', 'created_at']),
        ];
    }
}
