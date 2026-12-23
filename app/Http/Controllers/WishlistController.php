<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\WishlistService;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlist)
    {
    }

    public function index(Request $request)
    {
        return view('wishlist.index', ['products' => $this->wishlist->products($request->user())]);
    }

    /** Heart button for logged-in customers: saves or removes the product. */
    public function toggle(Request $request, string $slug)
    {
        $product = $this->visibleProduct($slug);
        $user = $request->user();

        if ($this->wishlist->has($user, $product->id)) {
            $this->wishlist->remove($user, $product);
            $message = __('Removed from your wishlist.');
        } else {
            $this->wishlist->add($user, $product);
            $message = __('Saved to your wishlist.');
        }

        // Hearts save in the background (JSON) and only update themselves and the wishlist count.
        // Without JavaScript the form posts normally and comes back to the same page.
        if ($request->expectsJson()) {
            return response()->json([
                'saved' => $this->wishlist->has($user, $product->id),
                'message' => $message,
                'count' => $this->wishlist->count($user),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Heart button for guests: sends them to log in, then comes here, saves the product
     * and returns them to its page.
     */
    public function save(Request $request, string $slug)
    {
        $product = $this->visibleProduct($slug);
        $this->wishlist->add($request->user(), $product);

        return redirect()->route('products.show', $product->slug)->with('success', __('Saved to your wishlist.'));
    }

    private function visibleProduct(string $slug): Product
    {
        return Product::where('slug', $slug)->where('is_hidden', false)->where('is_available', true)->firstOrFail();
    }
}
