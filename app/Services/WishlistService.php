<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\UniqueConstraintViolationException;

/** Saved products for logged-in customers. One wishlist per user, one row per product. */
class WishlistService
{
    /** @var array<int, true>|null product ids for the current user, loaded once per request */
    private ?array $ids = null;

    private int|string|null $idsFor = null;

    public function ids(?Authenticatable $user): array
    {
        if (! $user) {
            return [];
        }

        if ($this->idsFor !== $user->getAuthIdentifier()) {
            $this->ids = null;
            $this->idsFor = $user->getAuthIdentifier();
        }

        return $this->ids ??= WishlistItem::query()
            ->whereIn('wishlist_id', Wishlist::where('user_id', $user->getAuthIdentifier())->select('id'))
            ->pluck('product_id')
            ->flip()
            ->map(fn () => true)
            ->all();
    }

    public function has(?Authenticatable $user, int $productId): bool
    {
        return isset($this->ids($user)[$productId]);
    }

    public function count(?Authenticatable $user): int
    {
        return count($this->ids($user));
    }

    /** Adds the product. Safe to call twice. */
    public function add(Authenticatable $user, Product $product): void
    {
        $wishlist = Wishlist::firstOrCreate(['user_id' => $user->getAuthIdentifier()]);

        try {
            WishlistItem::firstOrCreate(['wishlist_id' => $wishlist->id, 'product_id' => $product->id]);
        } catch (UniqueConstraintViolationException) {
            // Two taps at once: the product is already saved, which is what we wanted.
        }

        $this->ids = null;
    }

    public function remove(Authenticatable $user, Product $product): void
    {
        $wishlist = Wishlist::where('user_id', $user->getAuthIdentifier())->first();

        if ($wishlist) {
            WishlistItem::where('wishlist_id', $wishlist->id)->where('product_id', $product->id)->delete();
        }

        $this->ids = null;
    }

    /** Saved products that can still be shown in the store. */
    public function products(Authenticatable $user)
    {
        return Product::query()->withRatings()
            ->whereIn('id', WishlistItem::query()
                ->whereIn('wishlist_id', Wishlist::where('user_id', $user->getAuthIdentifier())->select('id'))
                ->select('product_id'))
            ->where('is_hidden', false)->where('is_available', true)
            ->with(['category', 'images', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price_minor')])
            ->latest()->get();
    }
}
