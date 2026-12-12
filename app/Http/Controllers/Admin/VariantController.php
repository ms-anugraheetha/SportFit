<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:120', Rule::unique('product_variants', 'sku')->ignore($variant?->id)],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.999', 'regex:/^\d+(\.\d{1,3})?$/'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'integer', Rule::exists('product_attribute_values', 'id')],
        ]);

        if ($variant && (int) $validated['stock_quantity'] < $variant->reserved_quantity) {
            throw ValidationException::withMessages([
                'stock_quantity' => "Stock cannot be lower than the {$variant->reserved_quantity} units reserved by open orders.",
            ]);
        }

        $valueIds = array_values(array_filter($validated['values'] ?? []));

        $attributeIds = ProductAttributeValue::whereIn('id', $valueIds)->pluck('product_attribute_id');
        if ($attributeIds->count() !== $attributeIds->unique()->count()) {
            throw ValidationException::withMessages(['values' => 'Choose only one value per attribute.']);
        }

        return [[
            'sku' => $validated['sku'] ?? null,
            'price_minor' => Money::toMinor($validated['price']),
            'stock_quantity' => (int) $validated['stock_quantity'],
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
            'is_active' => $request->boolean('is_active'),
        ], $valueIds];
    }
}
