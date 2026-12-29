<?php

namespace Tests\Feature\Admin;

use App\Models\ProductAttribute;

class VariantTest extends AdminTestCase
{
    private function attributes(): array
    {
        $weight = ProductAttribute::create(['name' => 'Weight', 'sort_order' => 1]);
        $colour = ProductAttribute::create(['name' => 'Colour', 'sort_order' => 2]);

        return [
            $weight->values()->create(['value' => '10 kg', 'sort_order' => 0]),
            $weight->values()->create(['value' => '20 kg', 'sort_order' => 1]),
            $colour->values()->create(['value' => 'Black', 'sort_order' => 0]),
        ];
    }

    public function test_price_typed_in_kwd_is_saved_as_fils(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/variants", [
            'sku' => 'TRD-1', 'price' => '12.5', 'stock_quantity' => 7, 'is_active' => 1,
        ])->assertRedirect();

        $variant = $product->variants()->firstOrFail();
        $this->assertSame(12500, $variant->price_minor);
        $this->assertSame(7, $variant->stock_quantity);
    }

    public function test_more_than_three_decimals_is_rejected(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/variants", [
            'price' => '12.5555', 'stock_quantity' => 1,
        ])->assertSessionHasErrors('price');
    }

    public function test_sku_must_be_unique(): void
    {
        $product = $this->product();
        $this->variant($product, ['sku' => 'DUP']);

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/variants", [
            'sku' => 'DUP', 'price' => '1', 'stock_quantity' => 1,
        ])->assertSessionHasErrors('sku');
    }

    public function test_one_value_per_attribute_is_enforced(): void
    {
        [$ten, $twenty] = $this->attributes();
        $product = $this->product();

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/variants", [
            'price' => '1', 'stock_quantity' => 1, 'values' => [$ten->id, $twenty->id],
        ])->assertSessionHasErrors('values');

        $this->assertSame(0, $product->variants()->count());
    }

    public function test_variant_label_comes_from_its_attribute_values(): void
    {
        [$ten, , $black] = $this->attributes();
        $product = $this->product();

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/variants", [
            'price' => '5', 'stock_quantity' => 1, 'values' => [$ten->id, $black->id],
        ])->assertRedirect();

        $this->assertSame('10 kg / Black', $product->variants()->first()->label);
    }

    public function test_variant_can_be_updated_and_stock_marked_low(): void
    {
        $product = $this->product();
        $variant = $this->variant($product, ['sku' => 'A']);

        $this->actingAs($this->staff())->put("/admin/products/{$product->id}/variants/{$variant->id}", [
            'sku' => 'A', 'price' => '20.250', 'stock_quantity' => 3, 'low_stock_threshold' => 5,
        ])->assertRedirect();

        $variant->refresh();
        $this->assertSame(20250, $variant->price_minor);
        $this->assertTrue($variant->is_low_stock);
    }

    public function test_variant_of_another_product_cannot_be_edited_through_this_product(): void
    {
        $a = $this->product('A');
        $b = $this->product('B');
        $variant = $this->variant($b);

        $this->actingAs($this->staff())->put("/admin/products/{$a->id}/variants/{$variant->id}", [
            'price' => '1', 'stock_quantity' => 1,
        ])->assertNotFound();
    }

    public function test_attribute_values_are_managed_from_text(): void
    {
        $this->actingAs($this->staff())->post('/admin/attributes', [
            'name' => 'Colour', 'values' => "Black | أسود\nRed",
        ])->assertRedirect('/admin/attributes');

        $attribute = ProductAttribute::where('name', 'Colour')->firstOrFail();
        $this->assertSame(['Black', 'Red'], $attribute->values->pluck('value')->all());
        $this->assertSame('أسود', $attribute->values->first()->value_ar);
    }

    public function test_attribute_value_in_use_is_not_removed(): void
    {
        [$ten, $twenty] = $this->attributes();
        $variant = $this->variant($this->product());
        $variant->attributeValues()->sync([$ten->id]);

        $this->actingAs($this->staff())->put("/admin/attributes/{$ten->product_attribute_id}", [
            'name' => 'Weight', 'values' => '',
        ]);

        $remaining = $ten->attribute->values()->pluck('value')->all();
        $this->assertSame(['10 kg'], $remaining);
    }

    public function test_saving_a_form_opened_before_an_order_shipped_keeps_the_new_stock(): void
    {
        $product = $this->product();
        $variant = $this->variant($product, ['sku' => 'ST-1', 'stock_quantity' => 10]);
        $this->actingAs($this->staff())->get("/admin/products/{$product->id}/edit")->assertSee('name="stock_seen" value="10"', false);

        $variant->update(['stock_quantity' => 8]);   // an order for 2 ships while the page is open
        $save = fn (int $stock) => $this->put("/admin/products/{$product->id}/variants/{$variant->id}", [
            'sku' => 'ST-1', 'price' => '15', 'stock_quantity' => $stock, 'stock_seen' => 10, 'is_active' => 1,
        ]);

        // The stock box was edited too: which number is right is not ours to guess.
        $save(20)->assertSessionHasErrors('stock_quantity');
        $this->assertSame(8, $variant->fresh()->stock_quantity);

        // Only the price was edited.
        $save(10)->assertSessionHasNoErrors();
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame(15000, $variant->fresh()->price_minor);
    }
}
