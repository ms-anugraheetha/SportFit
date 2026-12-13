<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;

/** Variations (attribute values, SKU, price, stock) can be entered on the New product form itself. */
class ProductCreateVariationsTest extends AdminTestCase
{
    private array $weight = [];
    private array $colour = [];
    private int $weightId;
    private int $colourId;

    protected function setUp(): void
    {
        parent::setUp();

        $weight = ProductAttribute::create(['name' => 'Weight', 'sort_order' => 1]);
        $colour = ProductAttribute::create(['name' => 'Colour', 'sort_order' => 2]);
        $this->weightId = $weight->id;
        $this->colourId = $colour->id;
        $this->weight = [$weight->values()->create(['value' => '10 kg'])->id, $weight->values()->create(['value' => '20 kg'])->id];
        $this->colour = [$colour->values()->create(['value' => 'Black'])->id, $colour->values()->create(['value' => 'Red'])->id];
    }

    private function payload(array $variants): array
    {
        return ['category_id' => $this->category()->id, 'name' => 'Dumbbell set', 'variants' => $variants];
    }

    private function create(array $variants)
    {
        return $this->actingAs($this->staff())->post('/admin/products', $this->payload($variants));
    }

    public function test_new_product_form_offers_the_attributes_and_more_rows(): void
    {
        $this->actingAs($this->staff())->get('/admin/products/create')->assertOk()
            ->assertSee('Variations')
            ->assertSee('Weight')->assertSee('Colour')->assertSee('10 kg')->assertSee('Black')
            ->assertSee('Add another variation')
            ->assertSee('name="variants[0][price]"', false)
            ->assertSee('variants[__INDEX__][price]', false);   // the blueprint for extra rows
    }

    public function test_product_is_created_with_its_variations_in_one_go(): void
    {
        $this->create([
            ['values' => [$this->weightId => $this->weight[0], $this->colourId => $this->colour[0]], 'sku' => 'DB-10-BLK', 'price' => '24.5', 'stock_quantity' => '8', 'low_stock_threshold' => '2', 'is_active' => '1'],
            ['values' => [$this->weightId => $this->weight[1]], 'sku' => 'DB-20', 'price' => '39.000', 'stock_quantity' => '3', 'is_active' => '0'],
        ])->assertRedirect();

        $product = Product::where('name', 'Dumbbell set')->firstOrFail();
        $variants = $product->variants()->with('attributeValues')->orderBy('id')->get();

        $this->assertCount(2, $variants);
        $this->assertSame([24500, 8, 2, true], [$variants[0]->price_minor, $variants[0]->stock_quantity, $variants[0]->low_stock_threshold, $variants[0]->is_active]);
        $this->assertSame('10 kg / Black', $variants[0]->label);
        $this->assertSame([39000, 3, 5, false], [$variants[1]->price_minor, $variants[1]->stock_quantity, $variants[1]->low_stock_threshold, $variants[1]->is_active]);
        $this->assertSame('20 kg', $variants[1]->label);
    }

    public function test_a_standard_version_needs_no_attribute_values(): void
    {
        $this->create([['price' => '10', 'stock_quantity' => '5']])->assertRedirect();

        $variant = Product::where('name', 'Dumbbell set')->firstOrFail()->variants()->firstOrFail();
        $this->assertSame(10000, $variant->price_minor);
        $this->assertCount(0, $variant->attributeValues);
    }

    public function test_blank_rows_are_ignored_and_the_product_still_saves(): void
    {
        $this->create([['price' => '', 'sku' => '', 'stock_quantity' => '0', 'low_stock_threshold' => '5', 'is_active' => '1']])->assertRedirect();

        $this->assertSame(0, Product::where('name', 'Dumbbell set')->firstOrFail()->variants()->count());
    }

    public function test_a_bad_row_saves_nothing_at_all(): void
    {
        $this->create([
            ['price' => '10', 'stock_quantity' => '5'],
            ['price' => '12.5555', 'stock_quantity' => '5'],
        ])->assertSessionHasErrors('variants.1.price');

        $this->assertSame(0, Product::count());
        $this->assertSame(0, ProductVariant::count());
    }

    public function test_half_filled_row_needs_a_price(): void
    {
        $this->create([['sku' => 'ONLY-SKU', 'stock_quantity' => '4']])->assertSessionHasErrors('variants.0.price');

        $this->assertSame(0, Product::count());
    }

    public function test_one_value_per_attribute_and_unique_skus(): void
    {
        $this->create([['values' => [$this->weightId => $this->weight[0], 99 => $this->weight[1]], 'price' => '5', 'stock_quantity' => '1']])
            ->assertSessionHasErrors('variants.0.values');

        $this->create([
            ['sku' => 'SAME', 'price' => '5', 'stock_quantity' => '1'],
            ['sku' => 'SAME', 'price' => '6', 'stock_quantity' => '1'],
        ])->assertSessionHasErrors('variants');

        $this->assertSame(0, Product::count());

        $existing = $this->product('Existing');
        $existing->variants()->create(['sku' => 'TAKEN', 'price_minor' => 1000, 'stock_quantity' => 1, 'low_stock_threshold' => 5, 'is_active' => true]);
        $this->create([['sku' => 'TAKEN', 'price' => '5', 'stock_quantity' => '1']])->assertSessionHasErrors('variants.0.sku');
        $this->assertSame(1, Product::count());
    }

    public function test_unknown_attribute_value_is_rejected(): void
    {
        $this->create([['values' => [$this->weightId => 999999], 'price' => '5', 'stock_quantity' => '1']])
            ->assertSessionHasErrors('variants.0.values.' . $this->weightId);
    }

    public function test_only_catalogue_staff_can_create_products(): void
    {
        $this->actingAs($this->staff(Role::OrderStaff))->post('/admin/products', $this->payload([['price' => '5', 'stock_quantity' => '1']]))->assertForbidden();
        $this->assertSame(0, Product::count());
    }
}
