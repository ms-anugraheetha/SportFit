<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\Cookie;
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

    /** Add a variation. Returns an error message, or null when it worked. */
    public function add(ProductVariant $variant, int $quantity): ?string
    {
        $variant->loadMissing('product');

        if (! $this->isPurchasable($variant)) {
            return __('This item is not available.');
        }

        // Check against what is already in the cart before creating one,
        // so a refused add leaves no empty cart behind.
        $existing = $this->current()?->items()->where('product_variant_id', $variant->id)->first();
        $newQuantity = ($existing?->quantity ?? 0) + $quantity;

        if ($newQuantity > $variant->available_quantity) {
            return __('Not enough stock available for that quantity.');
        }

        $cart = $this->current(true);

        if ($existing) {
            $existing->update(['quantity' => $newQuantity]);
        } else {
            CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => $quantity]);
        }

        return null;
    }

    public function isPurchasable(ProductVariant $variant): bool
    {
        $product = $variant->product;

        return $variant->is_active
            && $variant->available_quantity > 0
            && $product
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

        foreach ($guest->items()->with('productVariant')->get() as $item) {
            $variant = $item->productVariant;
            if (! $variant || $variant->available_quantity <= 0) {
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
