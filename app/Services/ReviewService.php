<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;

class ReviewService
{
    /**
     * Verified Buyer: the reviewer's email matches a delivered order that contains this product.
     * Returns that order's id, or null when there is none.
     */
    public function verifiedOrderId(?string $email, int $productId): ?int
    {
        if (blank($email)) {
            return null;
        }

        return Order::where('order_status', OrderStatus::Delivered->value)
            ->whereRaw('lower(email) = ?', [strtolower(trim($email))])
            ->whereHas('items', fn ($q) => $q->where('product_id', $productId))
            ->orderByDesc('id')
            ->value('id');
    }
}
