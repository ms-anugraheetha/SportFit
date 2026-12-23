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
 * Product images: upload, replace, delete, reorder (buttons or drag and drop), alt text and the main image.
 * The limit per product is 8 by default (settings key "max_product_images"). Files are checked by content
 * (real JPG/PNG/WebP image), size and pixel dimensions; a file is removed from storage only after the
 * database change has been saved.
 */
class ImageController extends Controller
{
    /** Rules for one uploaded picture. The pixel cap stops "image bombs" that are tiny files but huge pictures. */
    public static function fileRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb'), 'dimensions:max_width=6000,max_height=6000'];
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => self::fileRules(),
        ], [
            'images.*.dimensions' => 'Each image must be at most 6000 × 6000 pixels.',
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

        DB::transaction(function () use ($product, $image) {
            $image->delete();
            if ($image->is_primary) {
                $product->images()->first()?->update(['is_primary' => true]);
            }
        });
        Storage::disk(config('sportfit.images.disk'))->delete($image->image);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image deleted.');
    }

    /** Swap the picture file but keep the image's place, main-image status and alt text. */
    public function replace(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $request->validate(['image' => array_merge(['required'], self::fileRules())], [
            'image.dimensions' => 'The image must be at most 6000 × 6000 pixels.',
        ]);

        $disk = config('sportfit.images.disk');
        $old = $image->image;
        $new = $request->file('image')->store("products/{$product->id}", $disk);

        try {
            $image->update(['image' => $new]);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($new);

            throw $e;
        }
        Storage::disk($disk)->delete($old);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image replaced.');
    }

    /** Alt text: describes the picture for screen readers and search engines. */
    public function update(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:255']]);
        $image->update(['alt_text' => trim((string) ($data['alt_text'] ?? '')) ?: $product->name]);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image description saved.');
    }

    /** Save a whole new order at once (drag and drop). Every image of the product must be listed once. */
    public function order(Request $request, Product $product)
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        $current = $product->images()->pluck('id')->all();
        $ids = array_map('intval', $ids);
        if (count($ids) !== count($current) || array_diff($ids, $current)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'The image list has changed. Reload the page and try again.'], 422)
                : back()->with('error', 'The image list has changed. Reload the page and try again.');
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                ProductImage::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return $request->expectsJson()
            ? response()->json(['message' => 'Order saved.'])
            : redirect()->route('admin.products.edit', $product)->with('success', 'Image order saved.');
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
