<?php

namespace Tests\Feature\Admin;

use App\Models\Product;

class ProductSpecTest extends AdminTestCase
{
    private function payload(array $specs): array
    {
        return ['category_id' => $this->category()->id, 'name' => 'Kettlebell', 'is_available' => 1, 'specs' => $specs];
    }

    public function test_details_are_optional(): void
    {
        $this->actingAs($this->staff())->post('/admin/products', $this->payload([]))->assertRedirect();

        $this->assertSame(0, Product::where('slug', 'kettlebell')->firstOrFail()->specs()->count());
    }

    public function test_any_named_details_can_be_saved_and_blank_rows_are_ignored(): void
    {
        $this->actingAs($this->staff())->post('/admin/products', $this->payload([
            ['name' => 'Colour', 'value' => 'Black', 'name_ar' => 'اللون', 'value_ar' => 'أسود'],
            ['name' => '', 'value' => ''],
            ['name' => 'Handle grip', 'value' => 'Knurled'],
        ]))->assertRedirect();

        $specs = Product::where('slug', 'kettlebell')->firstOrFail()->specs;
        $this->assertSame(['Colour', 'Handle grip'], $specs->pluck('name')->all());
        $this->assertSame('أسود', $specs->first()->value_ar);
    }

    public function test_a_detail_needs_both_name_and_value_and_nothing_is_saved_otherwise(): void
    {
        $this->actingAs($this->staff())->post('/admin/products', $this->payload([['name' => 'Weight', 'value' => '']]))
            ->assertSessionHasErrors('specs');

        $this->assertNull(Product::where('slug', 'kettlebell')->first());
    }

    public function test_editing_replaces_the_details_and_the_store_shows_them_in_the_right_language(): void
    {
        $user = $this->staff();
        $product = $this->product('Barbell');
        $product->specs()->create(['name' => 'Old', 'value' => 'Gone']);

        $this->actingAs($user)->put("/admin/products/{$product->id}", [
            'category_id' => $product->category_id, 'name' => 'Barbell', 'slug' => 'barbell', 'is_available' => 1,
            'specs' => [['name' => 'Weight', 'value' => '20 kg', 'name_ar' => 'الوزن', 'value_ar' => '٢٠ كجم']],
        ])->assertRedirect();

        $this->assertSame(['Weight'], $product->fresh()->specs->pluck('name')->all());

        $this->get('/en/products/barbell')->assertSee('Specifications')->assertSee('20 kg')->assertDontSee('Gone');
        $this->get('/ar/products/barbell')->assertSee('الوزن')->assertSee('٢٠ كجم');
    }

    public function test_order_staff_cannot_edit_details(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff(\App\Enums\Role::OrderStaff))->put("/admin/products/{$product->id}", ['specs' => []])->assertForbidden();
    }
}
