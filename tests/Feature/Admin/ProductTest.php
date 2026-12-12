<?php

namespace Tests\Feature\Admin;

use App\Models\Product;

class ProductTest extends AdminTestCase
{
    public function test_product_is_created_with_english_and_arabic_text(): void
    {
        $category = $this->category();

        $this->actingAs($this->staff())->post('/admin/products', [
            'category_id' => $category->id,
            'name' => 'Spin Bike', 'name_ar' => 'دراجة',
            'description' => 'Quiet flywheel', 'description_ar' => 'عجلة هادئة',
            'is_available' => 1,
        ])->assertRedirect();

        $product = Product::where('slug', 'spin-bike')->firstOrFail();
        $this->assertSame('دراجة', $product->name_ar);
        $this->assertTrue($product->is_available);
    }

    public function test_product_requires_a_name_and_category(): void
    {
        $this->actingAs($this->staff())->post('/admin/products', [])
            ->assertSessionHasErrors(['name', 'category_id']);
    }

    public function test_slug_is_kept_unique_when_editing(): void
    {
        $user = $this->staff();
        $this->product('Bench');
        $other = $this->product('Rack');

        $this->actingAs($user)->put("/admin/products/{$other->id}", [
            'category_id' => $other->category_id, 'name' => 'Rack', 'slug' => 'bench',
        ])->assertSessionHasErrors('slug');
    }

    public function test_product_can_be_updated_and_deleted(): void
    {
        $user = $this->staff();
        $product = $this->product();

        $this->actingAs($user)->put("/admin/products/{$product->id}", [
            'category_id' => $product->category_id, 'name' => 'Treadmill X', 'is_hidden' => 1,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame('Treadmill X', $product->name);
        $this->assertTrue($product->is_hidden);
        $this->assertFalse($product->is_available);

        $this->actingAs($user)->delete("/admin/products/{$product->id}");
        $this->assertSoftDeleted($product);
    }

    public function test_list_search_and_stock_filters(): void
    {
        $user = $this->staff();
        $bench = $this->product('Bench');
        $this->variant($bench, ['sku' => 'BN-1', 'stock_quantity' => 0]);
        $rack = $this->product('Rack');
        $this->variant($rack, ['sku' => 'RK-1', 'stock_quantity' => 2]);
        $bike = $this->product('Bike');
        $this->variant($bike, ['sku' => 'BK-1', 'stock_quantity' => 50]);

        $this->actingAs($user)->get('/admin/products?stock=out')->assertSee('Bench')->assertDontSee('Rack')->assertDontSee('Bike');
        $this->actingAs($user)->get('/admin/products?stock=low')->assertSee('Rack')->assertDontSee('Bench');
        $this->actingAs($user)->get('/admin/products?category='.$bike->category_id)->assertOk();
    }
}
