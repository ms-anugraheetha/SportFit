<?php

namespace App\Services\ProductImport;

/**
 * The columns an import file can have. One row = one variation (SKU). The template, the export and
 * the automatic column matching all use these keys as headers.
 */
final class ImportColumns
{
    /** key => [label, help, other header spellings that are matched automatically] */
    public const FIELDS = [
        'sku' => ['SKU', 'Required. Unique code of the variation. An existing SKU updates that variation.', ['variant_sku', 'variation_sku', 'code', 'product_code', 'item_code']],
        'product_name' => ['Product name', 'Required for a new product.', ['name', 'title', 'product', 'name_en', 'product_name_en']],
        'product_name_ar' => ['Product name (Arabic)', 'Optional.', ['name_ar', 'arabic_name', 'title_ar']],
        'product_slug' => ['Product slug', 'Optional. Rows with the same slug become variations of one product; a slug that already exists adds the variation to that product. Blank: made from the name.', ['slug', 'handle', 'url_key']],
        'category' => ['Category', 'Required for a new product. English name or slug of an existing category or subcategory, or "Main > Sub" (e.g. Cardio > Treadmills).', ['category_name', 'category_slug', 'type']],
        'brand' => ['Brand', 'Optional. English or Arabic name of an existing brand (Admin > Brands).', ['brand_name', 'manufacturer', 'make']],
        'short_description' => ['Short description', 'Optional, up to 500 characters.', ['summary', 'short_description_en']],
        'short_description_ar' => ['Short description (Arabic)', 'Optional, up to 500 characters.', ['summary_ar']],
        'description' => ['Description', 'Optional, up to 10,000 characters.', ['description_en', 'long_description', 'body']],
        'description_ar' => ['Description (Arabic)', 'Optional, up to 10,000 characters.', ['arabic_description']],
        'price' => ['Price (KWD)', 'Required for a new variation. Up to 3 decimals, for example 125.500.', ['price_kwd', 'unit_price', 'selling_price']],
        'stock' => ['Stock', 'Units on hand, whole number. New variations default to 0.', ['stock_quantity', 'quantity', 'qty', 'inventory', 'on_hand']],
        'low_stock_threshold' => ['Low-stock level', 'Optional whole number. New variations default to 5.', ['low_stock', 'reorder_level']],
        'attributes' => ['Attributes', 'Optional. For example "Colour: Black | Weight: 20 kg". Attributes must exist; new values are added.', ['options', 'variation', 'variant']],
        'variation_active' => ['Variation active', 'yes / no. New variations default to yes.', ['variant_active', 'active', 'is_active']],
        'available' => ['Available for sale', 'yes / no. New products default to yes.', ['is_available', 'for_sale']],
        'visible' => ['Visible in store', 'yes / no. New products default to yes.', ['is_visible', 'published', 'show']],
        'featured' => ['Featured', 'yes / no.', ['is_featured']],
        'best_seller' => ['Best seller', 'yes / no.', ['bestseller', 'is_best_seller']],
        'new_arrival' => ['New arrival', 'yes / no.', ['is_new', 'new']],
        'dispatch_time' => ['Dispatch time', 'Optional, for example "2-3 days".', ['delivery_time', 'lead_time']],
        'meta_title' => ['SEO title', 'Optional, up to 255 characters.', ['seo_title']],
        'meta_description' => ['SEO description', 'Optional, up to 500 characters.', ['seo_description']],
    ];

    public const PRODUCT_FIELDS = [
        'product_name', 'product_name_ar', 'category', 'brand', 'short_description', 'short_description_ar', 'description',
        'description_ar', 'available', 'visible', 'featured', 'best_seller', 'new_arrival', 'dispatch_time',
        'meta_title', 'meta_description',
    ];

    public static function keys(): array
    {
        return array_keys(self::FIELDS);
    }

    public static function label(string $key): string
    {
        return self::FIELDS[$key][0] ?? $key;
    }

    /** "Product Name (EN)" -> "product_name_en" */
    public static function normalise(string $header): string
    {
        $header = preg_replace('/^\x{FEFF}/u', '', $header);

        return trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim($header))), '_');
    }

    /**
     * Match file headers to fields: [field key => column index]. Each column is used at most once.
     *
     * @param  array<int, string>  $headers
     */
    public static function guessMapping(array $headers): array
    {
        $normalised = array_map(fn ($h) => self::normalise((string) $h), $headers);
        $mapping = [];
        $used = [];

        foreach (self::FIELDS as $key => [$label, , $aliases]) {
            $candidates = array_merge([$key, self::normalise($label)], $aliases);
            foreach ($candidates as $candidate) {
                $index = array_search($candidate, $normalised, true);
                if ($index !== false && ! isset($used[$index])) {
                    $mapping[$key] = $index;
                    $used[$index] = true;
                    break;
                }
            }
        }

        return $mapping;
    }
}
