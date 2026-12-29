<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One cart per logged-in user, or per browser for guests (30-day cookie token).
 * The cart never reserves stock; reservation happens at checkout (Step 4).
 */
class CartService
{
    public const COOKIE = 'cart_token';

    public const GUEST_DAYS = 30;

    public function current(bool $create = false): ?Cart
    {
        $user = auth()->user();

        if ($user) {
            return $create ? Cart::firstOrCreate(['user_id' => $user->id]) : Cart::where('user_id', $user->id)->first();
        }

        $token = $this->guestToken($create);
        if (! $token) {
            return null;
        }

        $cart = Cart::whereNull('user_id')->where('session_id', $token)->first();

        if (! $cart && $create) {
            $cart = Cart::create(['session_id' => $token]);
        }

        return $cart;
    }

    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /** The cart's lines with what the pages need. Deleted products are included: they are shown as no longer available. */
    public function items(?Cart $cart): Collection
    {
        return $cart
            ? $cart->items()->with(['productVariant.product' => fn ($q) => $q->withTrashed(), 'productVariant.attributeValues'])->get()
            : collect();
    }

    /** Add a variation. Returns an error message, or null when it worked. */
    public function add(ProductVariant $variant, int $quantity): ?string
    {
        $variant->loadMissing('product');

        if (! $this->isPurchasable($variant)) {
            return __('This item is not available.');
        }

        // Checked before a cart is created, so a refused add leaves no empty cart behind.
        if ($quantity > $variant->available_quantity) {
            return __('Not enough stock available for that quantity.');
        }

        $cart = $this->current(true);

        return DB::transaction(function () use ($cart, $variant, $quantity) {
            // One change at a time per cart: two adds at the same moment must not create two lines for one item.
            Cart::whereKey($cart->id)->lockForUpdate()->first();

            $existing = $cart->items()->where('product_variant_id', $variant->id)->first();
            $newQuantity = ($existing?->quantity ?? 0) + $quantity;

            if ($newQuantity > $variant->available_quantity) {
                return __('Not enough stock available for that quantity.');
            }

            if ($existing) {
                $existing->update(['quantity' => $newQuantity]);
            } else {
                CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => $quantity]);
            }

            return null;
        });
    }

    public function isPurchasable(ProductVariant $variant): bool
    {
        $product = $variant->product;

        return ! $variant->trashed()
            && $variant->is_active
            && $variant->available_quantity > 0
            && $product
            && ! $product->trashed()
            && $product->is_available
            && ! $product->is_hidden;
    }

    /** Move a guest cart into the user's cart after login, never exceeding stock. */
    public function mergeGuestCart(?string $token, User $user): void
    {
        if (! $token) {
            return;
        }

        $guest = Cart::whereNull('user_id')->where('session_id', $token)->first();
        if (! $guest) {
            return;
        }

        $target = Cart::firstOrCreate(['user_id' => $user->id]);

        DB::transaction(function () use ($guest, $target) {
            // The same lock as add() and checkout, in id order so two requests cannot block each other.
            $locked = Cart::whereKey([$guest->id, $target->id])->orderBy('id')->lockForUpdate()->get();
            if (! $locked->contains($guest)) {
                return;   // another request has just merged it
            }

            foreach ($guest->items()->with('productVariant')->get() as $item) {
                $variant = $item->productVariant;
                if (! $variant || $variant->trashed() || $variant->available_quantity <= 0) {
                    continue;
                }

                $existing = $target->items()->where('product_variant_id', $variant->id)->first();
                $quantity = min(($existing?->quantity ?? 0) + $item->quantity, $variant->available_quantity);

                if ($existing) {
                    $existing->update(['quantity' => $quantity]);
                } else {
                    CartItem::create(['cart_id' => $target->id, 'product_variant_id' => $variant->id, 'quantity' => $quantity]);
                }
            }

            $guest->items()->delete();
            $guest->delete();
        });
    }

    private function guestToken(bool $create): ?string
    {
        $request = request();

        if ($token = $request->attributes->get('cart_token')) {
            return $token;
        }

        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || strlen($token) !== 40) {
            if (! $create) {
                return null;
            }
            $token = Str::random(40);
        }

        if ($create) {
            Cookie::queue(Cookie::make(self::COOKIE, $token, self::GUEST_DAYS * 24 * 60));
        }

        $request->attributes->set('cart_token', $token);

        return $token;
    }
}
