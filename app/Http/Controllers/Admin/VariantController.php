<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\VariantFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Variations of a product. Each has its own SKU, price (typed in KWD) and stock,
 * and one value per attribute (for example 10 kg + Black).
 */
class VariantController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        [$data, $valueIds] = $this->validated($request);

        $variant = $product->variants()->create($data);
        $variant->attributeValues()->sync($valueIds);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Variation added.');
    }

    public function update(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        [$data, $valueIds] = $this->validated($request, $variant);

        $variant->update($data);
        $variant->attributeValues()->sync($valueIds);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Variation saved.');
    }

    public function destroy(Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_unless($variant->product_id === $product->id, 404);

        $variant->delete();

        return redirect()->route('admin.products.edit', $product)->with('success', 'Variation deleted.');
    }

    private function validated(Request $request, ?ProductVariant $variant = null): array
    {
        $validated = $request->validate(VariantFields::rules('', $variant?->id));

        if ($variant && (int) $validated['stock_quantity'] < $variant->reserved_quantity) {
            throw ValidationException::withMessages([
                'stock_quantity' => "Stock cannot be lower than the {$variant->reserved_quantity} units reserved by open orders.",
            ]);
        }

        return [
            VariantFields::columns($validated, $request->boolean('is_active')),
            VariantFields::valueIds($validated['values'] ?? []),
        ];
    }
}
