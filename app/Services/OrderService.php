<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Order status changes and the stock rules attached to them (approved rules):
 *  - stock is reserved when the order is placed,
 *  - deducted from on-hand stock only when the order is Shipped,
 *  - released again if the order is cancelled before shipping.
 * Every step is guarded by orders.stock_status so repeating it can never double-count.
 */
class OrderService
{
    /** Returns true when the status changed, false when it was a no-op (same status or not allowed). */
    public function changeStatus(Order $order, OrderStatus $to, ?User $by = null, ?string $notes = null): bool
    {
        $changed = DB::transaction(function () use ($order, $to, $by, $notes) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $from = $locked->order_status;

            if (! $from->canMoveTo($to)) {
                return false;
            }

            $items = $locked->items()->get();

            if ($to === OrderStatus::Shipped || $to === OrderStatus::Delivered) {
                $this->deductStock($locked, $items);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->releaseStock($locked, $items);
            }

            $locked->order_status = $to;
            if ($to === OrderStatus::Shipped) {
                $locked->shipped_at = now();
            }
            if ($to === OrderStatus::Delivered) {
                $locked->delivered_at = now();
                $locked->shipped_at ??= now();
            }
            $locked->save();

            OrderStatusHistory::create([
                'order_id' => $locked->id,
                'status' => $to->value,
                'changed_by' => $by?->id,
                'notes' => $notes,
                'created_at' => now(),
            ]);

            return true;
        });

        if ($changed) {
            $order->refresh();
            Mail::to($order->email)->queue((new OrderStatusChangedMail($order))->locale($order->locale));
        }

        return $changed;
    }

    /** Reserved -> deducted from on-hand stock. */
    private function deductStock(Order $order, $items): void
    {
        if ($order->stock_status !== 'reserved') {
            return;
        }

        foreach ($this->lockVariants($items) as $variantId => $variant) {
            $quantity = $items->where('product_variant_id', $variantId)->sum('quantity');
            $variant->stock_quantity = max(0, $variant->stock_quantity - $quantity);
            $variant->reserved_quantity = max(0, $variant->reserved_quantity - $quantity);
            $variant->save();
        }

        $order->stock_status = 'deducted';
    }

    /** Reserved -> released back to available stock. */
    private function releaseStock(Order $order, $items): void
    {
        if ($order->stock_status !== 'reserved') {
            return;
        }

        foreach ($this->lockVariants($items) as $variantId => $variant) {
            $quantity = $items->where('product_variant_id', $variantId)->sum('quantity');
            $variant->reserved_quantity = max(0, $variant->reserved_quantity - $quantity);
            $variant->save();
        }

        $order->stock_status = 'released';
    }

    /** Lock variant rows in id order so concurrent orders cannot deadlock. */
    public function lockVariants($items)
    {
        return ProductVariant::whereIn('id', $items->pluck('product_variant_id')->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }
}
