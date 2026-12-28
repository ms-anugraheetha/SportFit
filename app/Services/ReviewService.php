<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class ReviewService
{
    /**
     * Verified Buyer: the logged-in reviewer has a delivered order that contains this product, placed from their
     * account or with their email address once they have verified it. An email typed in the form proves nothing,
     * because anyone can type a real buyer's address.
     * Returns that order's id, or null when there is none.
     */
    public function verifiedOrderId(?User $user, int $productId): ?int
    {
        if ($user === null) {
            return null;
        }

        return Order::where('order_status', OrderStatus::Delivered->value)
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->when($user->hasVerifiedEmail(), fn ($q) => $q->orWhereRaw('lower(email) = ?', [mb_strtolower($user->email)])))
            ->whereHas('items', fn ($q) => $q->where('product_id', $productId))
            ->orderByDesc('id')
            ->value('id');
    }
}
