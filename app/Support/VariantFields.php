<?php

namespace App\Support;

use App\Models\ProductAttributeValue;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The rules for one variation (SKU, price typed in KWD, stock, one value per attribute), shared by the
 * "add/edit variation" form on a saved product and the variation rows on the New product form.
 */
final class VariantFields
{
    /** Validation rules. $prefix is '' for a single form, or 'variants.*.' for rows on the New product form. */
    public static function rules(string $prefix = '', ?int $ignoreVariantId = null): array
    {
        return [
            $prefix.'sku' => ['nullable', 'string', 'max:120', Rule::unique('product_variants', 'sku')->ignore($ignoreVariantId)],
            $prefix.'price' => ['required', 'numeric', 'min:0', 'max:999999.999', 'regex:/^\d+(\.\d{1,3})?$/'],
            $prefix.'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            $prefix.'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            $prefix.'values' => ['nullable', 'array'],
            $prefix.'values.*' => ['nullable', 'integer', Rule::exists('product_attribute_values', 'id')],
        ];
    }

    /** The chosen attribute value ids, refusing two values of the same attribute. */
    public static function valueIds(array $values, string $errorKey = 'values'): array
    {
        $ids = array_values(array_filter($values));

        $attributeIds = ProductAttributeValue::whereIn('id', $ids)->pluck('product_attribute_id');
        if ($attributeIds->count() !== $attributeIds->unique()->count()) {
            throw ValidationException::withMessages([$errorKey => 'Choose only one value per attribute.']);
        }

        return $ids;
    }

    /** Validated input as database columns (price in fils). */
    public static function columns(array $validated, bool $active): array
    {
        return [
            'sku' => ($validated['sku'] ?? null) ?: null,
            'price_minor' => Money::toMinor($validated['price']),
            'stock_quantity' => (int) $validated['stock_quantity'],
            'low_stock_threshold' => ($validated['low_stock_threshold'] ?? null) !== null && $validated['low_stock_threshold'] !== '' ? (int) $validated['low_stock_threshold'] : 5,
            'is_active' => $active,
        ];
    }
}
