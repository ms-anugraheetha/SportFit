<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Product images: upload, delete, reorder and choose the main one.
 * The limit per product is 8 by default (settings key "max_product_images").
 */
class ImageController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb')],
        ]);

        $max = (int) Setting::get('max_product_images', config('sportfit.images.max_per_product'));
        $existing = $product->images()->count();
        $incoming = count($request->file('images'));

        if ($existing + $incoming > $max) {
            return back()->withErrors([
                'images' => "A product can have at most {$max} images ({$existing} already uploaded).",
            ]);
        }

        $disk = config('sportfit.images.disk');
        $order = (int) $product->images()->max('sort_order');
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        foreach ($request->file('images') as $file) {
            $product->images()->create([
                'image' => $file->store("products/{$product->id}", $disk),
                'alt_text' => $product->name,
                'sort_order' => ++$order,
                'is_primary' => ! $hasPrimary,
            ]);
            $hasPrimary = true;
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Images uploaded.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk(config('sportfit.images.disk'))->delete($image->image);
        $wasPrimary = $image->is_primary;
        $image->delete();

        if ($wasPrimary) {
            $product->images()->first()?->update(['is_primary' => true]);
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image deleted.');
    }

    public function primary(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Main image changed.');
    }

    public function move(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $images = $product->images()->get()->values();
        $position = $images->search(fn ($item) => $item->id === $image->id);
        $swapWith = $direction === 'up' ? $position - 1 : $position + 1;

        if ($swapWith >= 0 && $swapWith < $images->count()) {
            // Renumber 1..n so the order is always clean, then swap the two neighbours.
            $ids = $images->pluck('id')->all();
            [$ids[$position], $ids[$swapWith]] = [$ids[$swapWith], $ids[$position]];

            DB::transaction(function () use ($ids) {
                foreach ($ids as $index => $id) {
                    ProductImage::whereKey($id)->update(['sort_order' => $index + 1]);
                }
            });
        }

        return redirect()->route('admin.products.edit', $product);
    }
}
