<?php

namespace App\Services\ProductImport;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Works out what each import row should do, using the same limits as the product forms.
 * Used twice: for the preview (nothing is saved) and again row by row during the import, so a
 * change made between preview and import is caught.
 *
 * Rules (also in the template's instructions):
 * - One row per variation; SKU identifies it. An existing SKU updates, a new SKU creates.
 * - On update a blank cell leaves the value unchanged; a cell is never used to clear a value.
 * - New SKUs with the same product_slug (or, without a slug, the same product name) become variations
 *   of one product; the first of those rows supplies the product's details. A product_slug that already
 *   exists adds the variation to that product.
 * - A SKU repeated in the file: the first row is used, the later ones are reported as duplicates.
 */
final class RowPlanner
{
    private const TRUE = ['yes', 'y', 'true', '1', 'on', 'نعم'];
    private const FALSE = ['no', 'n', 'false', '0', 'off', 'لا'];

    private const LIMITS = [
        'product_name' => 255, 'product_name_ar' => 255, 'product_slug' => 255,
        'short_description' => 500, 'short_description_ar' => 500,
        'description' => 10000, 'description_ar' => 10000,
        'dispatch_time' => 100, 'meta_title' => 255, 'meta_description' => 500,
    ];

    /** @var array<string, int> lower-case category slug, name or "parent > child" name => id */
    private array $categories = [];

    /** @var array<string, int> lower-case brand name => id */
    private array $brands = [];

    /** @var array<string, array{id: int, name: string, values: array<string, int>}> lower-case attribute name => attribute */
    private array $attributes = [];

    /** @var array<string, int> SKU => first row number */
    private array $seenSkus = [];

    /** @var array<string, array{row: int, product_id: ?int, ok: bool}> */
    private array $groups = [];

    public function __construct(private readonly string $mode, private readonly array $mapping)
    {
        // Main categories first, so a plain name that a main category and a subcategory share means the main one.
        $all = Category::query()->with('parent:id,name')->get(['id', 'parent_id', 'name', 'slug'])
            ->sortBy(fn ($c) => $c->parent_id === null ? 0 : 1);
        foreach ($all as $category) {
            $this->categories[mb_strtolower(trim((string) $category->slug))] = $category->id;
            $this->categories[mb_strtolower(trim((string) $category->name))] ??= $category->id;
            if ($category->parent) {
                $this->categories[self::categoryKey($category->parent->name.'>'.$category->name)] = $category->id;
            }
        }

        // English names first, so an Arabic name never hides another brand's English one.
        $brands = Brand::query()->get(['id', 'name', 'name_ar']);
        foreach (['name', 'name_ar'] as $column) {
            foreach ($brands->whereNotNull($column) as $brand) {
                $this->brands[mb_strtolower(trim($brand->{$column}))] ??= $brand->id;
            }
        }

        foreach (ProductAttribute::with('values')->get() as $attribute) {
            $entry = ['id' => $attribute->id, 'name' => $attribute->name, 'values' => []];
            foreach ($attribute->values as $value) {
                $entry['values'][mb_strtolower(trim((string) $value->value))] = $value->id;
                if ($value->value_ar) {
                    $entry['values'][mb_strtolower(trim($value->value_ar))] ??= $value->id;
                }
            }
            $this->attributes[mb_strtolower(trim((string) $attribute->name))] = $entry;
            if ($attribute->name_ar) {
                $this->attributes[mb_strtolower(trim($attribute->name_ar))] ??= $entry;
            }
        }
    }

    /** What later rows depend on, so a long import can continue in a new job. */
    public function state(): array
    {
        // SKUs as [sku, row] pairs: numeric SKUs as array keys would not survive JSON unchanged.
        return [
            'seen' => array_map(fn ($sku, $row) => [(string) $sku, $row], array_keys($this->seenSkus), $this->seenSkus),
            'groups' => $this->groups,
        ];
    }

    public function restore(?array $state): void
    {
        $this->seenSkus = [];
        foreach ($state['seen'] ?? [] as [$sku, $row]) {
            $this->seenSkus[$sku] = $row;
        }
        $this->groups = $state['groups'] ?? [];
    }

    /** @param  array<int, string>  $cells */
    public static function isBlank(array $cells): bool
    {
        return implode('', array_map('trim', $cells)) === '';
    }

    /** @param  array<int, string>  $cells  the row as read from the file */
    public function plan(int $line, array $cells): RowPlan
    {
        $get = fn (string $key): string => isset($this->mapping[$key]) ? trim((string) ($cells[$this->mapping[$key]] ?? '')) : '';

        if (self::isBlank($cells)) {
            $blank = new RowPlan(RowPlan::SKIPPED);
            $blank->notes[] = 'Blank row.';

            return $blank;
        }

        $plan = new RowPlan();
        $sku = $plan->sku = $get('sku');

        if ($sku === '') {
            return $plan->fail('SKU is required.');
        }
        if (mb_strlen($sku) > 120) {
            return $plan->fail('SKU is longer than 120 characters.');
        }
        if (isset($this->seenSkus[$sku])) {
            $plan->action = RowPlan::DUPLICATE;
            $plan->notes[] = "Same SKU as row {$this->seenSkus[$sku]}; only the first row with this SKU is imported.";

            return $plan;
        }
        $this->seenSkus[$sku] = $line;

        $variant = ProductVariant::withTrashed()->with('attributeValues')->where('sku', $sku)->first();
        $product = $variant ? Product::withTrashed()->find($variant->product_id) : null;

        if ($variant && $variant->trashed()) {
            return $plan->fail('This SKU belonged to a deleted variation. Use a new SKU.');
        }
        if ($variant && (! $product || $product->trashed())) {
            return $plan->fail('This SKU belongs to a deleted product. Restore the product first.');
        }
        if ($variant && $this->mode === 'create') {
            $plan->action = RowPlan::SKIPPED;
            $plan->notes[] = 'SKU already exists (this import only creates new products).';

            return $plan;
        }
        if (! $variant && $this->mode === 'update') {
            $plan->action = RowPlan::SKIPPED;
            $plan->notes[] = 'SKU not found (this import only updates existing products).';

            return $plan;
        }

        $this->readFields($plan, $get);

        return $variant
            ? $this->planUpdate($plan, $line, $get, $variant, $product)
            : $this->planCreate($plan, $line, $get);
    }

    /** After a new product is saved during the import, later rows of the same product join it. */
    public function productSaved(?string $groupKey, int $productId): void
    {
        if ($groupKey !== null && isset($this->groups[$groupKey])) {
            $this->groups[$groupKey]['product_id'] = $productId;
        }
    }

    /** A row of a new product failed while saving: later rows of that product must not create it again. */
    public function productFailed(?string $groupKey): void
    {
        if ($groupKey !== null && isset($this->groups[$groupKey]) && $this->groups[$groupKey]['product_id'] === null) {
            $this->groups[$groupKey]['ok'] = false;
        }
    }

    /** An attribute value created during the import is reused by later rows. */
    public function valueSaved(int $attributeId, string $value, int $valueId): void
    {
        foreach ($this->attributes as &$attribute) {
            if ($attribute['id'] === $attributeId) {
                $attribute['values'][mb_strtolower($value)] = $valueId;
            }
        }
    }

    private function planCreate(RowPlan $plan, int $line, callable $get): RowPlan
    {
        $plan->action = RowPlan::CREATE;
        $slug = $get('product_slug');
        $name = $get('product_name');

        if ($get('price') === '') {
            $plan->fail('Price is required for a new SKU.');
        }
        $plan->variant += ['stock_quantity' => 0, 'low_stock_threshold' => 5, 'is_active' => true];

        $plan->groupKey = $slug !== '' ? 'slug:'.mb_strtolower($slug) : ($name !== '' ? 'name:'.mb_strtolower($name) : null);
        if ($plan->groupKey === null) {
            return $plan->fail('Product name (or the slug of an existing product) is required for a new SKU.');
        }

        // A later row of a product that an earlier row of this file creates or points to.
        // The product's details come from that earlier row; product cells on this row are not used.
        if (isset($this->groups[$plan->groupKey])) {
            $group = $this->groups[$plan->groupKey];
            if (! $group['ok']) {
                return $plan->fail("The product on row {$group['row']} could not be imported, so this variation was not either.");
            }
            $plan->productId = $group['product_id'];
            $plan->product = [];
            $plan->notes[] = "Added as a variation of the product on row {$group['row']}.";

            return $plan;
        }

        $existing = $slug !== '' ? Product::withTrashed()->where('slug', $slug)->first() : null;
        if ($existing?->trashed()) {
            return $plan->fail("The product with slug \"{$slug}\" is deleted. Restore it first.");
        }

        if ($existing) {
            $plan->productId = $existing->id;
            $plan->notes[] = "Added as a new variation of the existing product \"{$existing->name}\".";
            $this->groups[$plan->groupKey] = ['row' => $line, 'product_id' => $existing->id, 'ok' => ! $plan->errors];

            return $plan;
        }

        // A new product.
        if ($slug !== '' && ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $plan->fail('Product slug may only use lower-case letters, numbers and single dashes.');
        }
        if ($name === '') {
            $plan->fail('Product name is required for a new product.');
        }
        if ($get('category') === '') {
            $plan->fail('Category is required for a new product.');
        }
        $plan->slug = $slug !== '' ? $slug : null;
        $plan->product += ['is_available' => true, 'is_hidden' => false];
        $plan->notes[] = 'New product.';
        $this->groups[$plan->groupKey] = ['row' => $line, 'product_id' => null, 'ok' => ! $plan->errors];

        return $plan;
    }

    private function planUpdate(RowPlan $plan, int $line, callable $get, ProductVariant $variant, Product $product): RowPlan
    {
        $plan->variantId = $variant->id;
        $plan->productId = $product->id;
        $slug = $get('product_slug');

        if ($slug !== '' && $slug !== $product->slug) {
            $plan->fail("This SKU belongs to the product with slug \"{$product->slug}\", not \"{$slug}\". Change a product's web address on its edit page.");
        }
        if (array_key_exists('stock_quantity', $plan->variant) && $plan->variant['stock_quantity'] < $variant->reserved_quantity) {
            $plan->fail("Stock cannot be lower than the {$variant->reserved_quantity} units reserved by open orders.");
        }

        // Later new SKUs with this product's slug join it.
        $this->groups['slug:'.mb_strtolower((string) $product->slug)] ??= ['row' => $line, 'product_id' => $product->id, 'ok' => true];

        // Keep only real changes, so re-importing the same file reports "unchanged".
        $plan->product = array_filter($plan->product, fn ($value, $column) => self::differs($product->{$column}, $value), ARRAY_FILTER_USE_BOTH);
        $plan->variant = array_filter($plan->variant, fn ($value, $column) => self::differs($variant->{$column}, $value), ARRAY_FILTER_USE_BOTH);

        $valuesChanged = false;
        if ($plan->values !== null) {
            $current = $variant->attributeValues->pluck('id')->sort()->values()->all();
            $wanted = collect($plan->values)->pluck('id')->sort()->values()->all();
            $valuesChanged = in_array(null, $wanted, true) || $current !== $wanted;
            if (! $valuesChanged) {
                $plan->values = null;
            }
        }

        $plan->action = ($plan->product || $plan->variant || $valuesChanged) ? RowPlan::UPDATE : RowPlan::UNCHANGED;
        if ($plan->action === RowPlan::UPDATE) {
            $changed = array_merge(array_keys($plan->product), array_keys($plan->variant), $valuesChanged ? ['attributes'] : []);
            $plan->notes[] = 'Changes: '.implode(', ', array_map(self::columnLabel(...), $changed)).'.';
        }

        return $plan;
    }

    /** Validate the cells that are filled in and turn them into column values on the plan. */
    private function readFields(RowPlan $plan, callable $get): void
    {
        foreach (self::LIMITS as $key => $max) {
            if (mb_strlen($get($key)) > $max) {
                $plan->fail(ImportColumns::label($key)." is longer than {$max} characters.");
            }
        }

        $text = [
            'product_name' => 'name', 'product_name_ar' => 'name_ar', 'short_description' => 'short_description',
            'short_description_ar' => 'short_description_ar', 'description' => 'description', 'description_ar' => 'description_ar',
            'dispatch_time' => 'dispatch_time', 'meta_title' => 'meta_title', 'meta_description' => 'meta_description',
        ];
        foreach ($text as $key => $column) {
            if (($value = $get($key)) !== '') {
                $plan->product[$column] = $value;
            }
        }

        if (($category = $get('category')) !== '') {
            $id = $this->categories[mb_strtolower($category)] ?? $this->categories[self::categoryKey($category)] ?? null;
            $id ? $plan->product['category_id'] = $id : $plan->fail("Category \"{$category}\" does not exist. Add it under Categories first.");
        }

        if (($brand = $get('brand')) !== '') {
            $id = $this->brands[mb_strtolower($brand)] ?? null;
            $id ? $plan->product['brand_id'] = $id : $plan->fail("Brand \"{$brand}\" does not exist. Add it under Brands first.");
        }

        foreach (['available' => 'is_available', 'featured' => 'featured', 'best_seller' => 'best_seller', 'new_arrival' => 'new_arrival'] as $key => $column) {
            $this->readBool($plan, $get($key), $key, fn ($v) => $plan->product[$column] = $v);
        }
        $this->readBool($plan, $get('visible'), 'visible', fn ($v) => $plan->product['is_hidden'] = ! $v);
        $this->readBool($plan, $get('variation_active'), 'variation_active', fn ($v) => $plan->variant['is_active'] = $v);

        if (($price = $get('price')) !== '') {
            $clean = str_replace([',', ' ', 'KWD', 'kwd', 'KD', 'kd', 'د.ك'], '', $price);
            if (! preg_match('/^\d{1,6}(\.\d{1,3})?$/', $clean)) {
                $plan->fail("Price \"{$price}\" is not valid. Use KWD with up to 3 decimals, for example 125.500.");
            } else {
                $plan->variant['price_minor'] = Money::toMinor($clean);
            }
        }

        foreach (['stock' => 'stock_quantity', 'low_stock_threshold' => 'low_stock_threshold'] as $key => $column) {
            if (($value = $get($key)) !== '') {
                $clean = preg_replace('/\.0+$/', '', str_replace([',', ' '], '', $value));
                if (! preg_match('/^\d{1,7}$/', $clean) || (int) $clean > 1000000) {
                    $plan->fail(ImportColumns::label($key)." \"{$value}\" must be a whole number from 0 to 1,000,000.");
                } else {
                    $plan->variant[$column] = (int) $clean;
                }
            }
        }

        if (($attributes = $get('attributes')) !== '') {
            $this->readAttributes($plan, $attributes);
        }
    }

    private function readBool(RowPlan $plan, string $value, string $key, callable $set): void
    {
        if ($value === '') {
            return;
        }
        $lower = mb_strtolower($value);
        if (in_array($lower, self::TRUE, true)) {
            $set(true);
        } elseif (in_array($lower, self::FALSE, true)) {
            $set(false);
        } else {
            $plan->fail(ImportColumns::label($key)." must be yes or no, not \"{$value}\".");
        }
    }

    /** "Colour: Black | Weight: 20 kg" */
    private function readAttributes(RowPlan $plan, string $cell): void
    {
        $plan->values = [];
        $used = [];

        foreach (preg_split('/\s*[|;\n]\s*/u', $cell, -1, PREG_SPLIT_NO_EMPTY) as $pair) {
            $parts = preg_split('/\s*[:=]\s*/u', $pair, 2);
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                $plan->fail("Attributes: \"{$pair}\" must look like \"Colour: Black\".");

                continue;
            }
            [$name, $value] = $parts;
            $attribute = $this->attributes[mb_strtolower($name)] ?? null;
            if (! $attribute) {
                $plan->fail("Attribute \"{$name}\" does not exist. Add it under Attributes first.");

                continue;
            }
            if (isset($used[$attribute['id']])) {
                $plan->fail("Attribute \"{$attribute['name']}\" is given more than once.");

                continue;
            }
            if (mb_strlen($value) > 100) {
                $plan->fail("Attribute value \"{$value}\" is longer than 100 characters.");

                continue;
            }
            $used[$attribute['id']] = true;
            $id = $attribute['values'][mb_strtolower($value)] ?? null;
            if (! $id) {
                $plan->notes[] = "New value \"{$value}\" will be added to {$attribute['name']}.";
            }
            $plan->values[] = ['attribute_id' => $attribute['id'], 'value' => $value, 'id' => $id];
        }
    }

    private static function differs(mixed $current, mixed $new): bool
    {
        return is_bool($new) ? (bool) $current !== $new : (string) $current !== (string) $new;
    }

    private static function columnLabel(string $column): string
    {
        return [
            'name' => 'name', 'name_ar' => 'Arabic name', 'category_id' => 'category', 'brand_id' => 'brand', 'is_available' => 'available',
            'is_hidden' => 'visibility', 'price_minor' => 'price', 'stock_quantity' => 'stock',
            'low_stock_threshold' => 'low-stock level', 'is_active' => 'variation active',
        ][$column] ?? str_replace('_', ' ', $column);
    }

    /** "Cardio > Treadmills", "cardio>treadmills" and "Cardio  >  Treadmills" all give the same key. */
    private static function categoryKey(string $text): string
    {
        return implode('>', array_map(fn ($part) => mb_strtolower(trim($part)), explode('>', $text)));
    }
}
