<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\DeliveryFee;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $carts)
    {
    }

    public function index()
    {
        $cart = $this->carts->current();

        $items = $cart
            ? $cart->items()->with(['productVariant.product', 'productVariant.attributeValues'])->get()
            : collect();

        // Anything that can no longer be bought (hidden, inactive, out of stock) is flagged.
        $items->each(function ($item) {
            $variant = $item->productVariant;
            $item->purchasable = $variant && $this->carts->isPurchasable($variant);
            $item->exceeds_stock = $variant && $item->quantity > $variant->available_quantity;
        });

        $subtotal = $items->where('purchasable', true)
            ->sum(fn ($item) => $item->productVariant->price_minor * min($item->quantity, $item->productVariant->available_quantity));

        $canCheckout = $items->isNotEmpty() && $items->every(fn ($item) => $item->purchasable && ! $item->exceeds_stock);

        return view('cart.index', compact('items', 'subtotal', 'canCheckout') + [
            'freeDelivery' => DeliveryFee::isFree($subtotal),
            'missingForFreeDelivery' => DeliveryFee::missing($subtotal),
        ]);
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $error = $this->carts->add(ProductVariant::findOrFail($validated['product_variant_id']), (int) $validated['quantity']);

        // Pages add to the cart in the background (JSON) and only update the cart count.
        // Without JavaScript the form posts normally and comes back to the same page.
        if ($request->expectsJson()) {
            return $error
                ? response()->json(['message' => $error, 'count' => $this->carts->count()], 422)
                : response()->json(['message' => __('Added to cart.'), 'count' => $this->carts->count()]);
        }

        return $error ? back()->with('error', $error) : back()->with('success', __('Added to cart.'));
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);

        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);

        if ($cartItem->productVariant->available_quantity < $validated['quantity']) {
            return back()->with('error', __('Not enough stock available for that quantity.'));
        }

        $cartItem->update(['quantity' => $validated['quantity']]);

        return back()->with('success', __('Cart updated.'));
    }

    public function remove(CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);

        $cartItem->delete();

        return back()->with('success', __('Item removed.'));
    }

    /** A cart item may only be changed through the cart it belongs to (guest or user). */
    private function authorizeCartItem(CartItem $cartItem): void
    {
        $cart = $this->carts->current();

        abort_unless($cart && $cartItem->cart_id === $cart->id, 403);
    }
}
