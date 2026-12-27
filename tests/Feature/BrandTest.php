<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Brand;
use App\Models\Product;
use App\Support\StorefrontCache;
use Tests\Feature\Admin\AdminTestCase;

class BrandTest extends AdminTestCase
{
    private function brand(string $name, ?string $arabic = null): Brand
    {
        return Brand::create(['name' => $name, 'name_ar' => $arabic, 'slug' => strtolower($name)]);
    }

    private function branded(string $product, ?Brand $brand, $category = null): Product
    {
        $model = $this->product($product, $category);
        $model->update(['brand_id' => $brand?->id]);
        StorefrontCache::flush();

        return $model;
    }

    public function test_product_manager_manages_brands_and_order_staff_cannot(): void
    {
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/brands')->assertForbidden();

        $this->actingAs($this->staff());
        $this->post('/admin/brands', ['name' => 'Spirit Fitness', 'name_ar' => 'سبيريت'])->assertRedirect('/admin/brands');
        $brand = Brand::firstOrFail();
        $this->assertSame('spirit-fitness', $brand->slug);
        $this->get('/admin/brands')->assertOk()->assertSee('Spirit Fitness');
        $this->get('/admin/brands/create')->assertOk();

        $this->post('/admin/brands', ['name' => 'SPIRIT fitness'])->assertSessionHasErrors('name');
        $this->put("/admin/brands/{$brand->id}", ['name' => 'Spirit'])->assertSessionHasNoErrors();
        $this->assertSame(['Spirit', 'spirit-fitness'], [$brand->fresh()->name, $brand->fresh()->slug]);
        $this->get("/admin/brands/{$brand->id}/edit")->assertOk()->assertSee('Edit Spirit');
    }

    public function test_a_brand_in_use_cannot_be_deleted(): void
    {
        $brand = $this->brand('Axox');
        $product = $this->branded('Bike', $brand);
        $this->actingAs($this->staff());

        $this->delete("/admin/brands/{$brand->id}")->assertSessionHas('error');
        $product->delete();
        $this->delete("/admin/brands/{$brand->id}")->assertSessionHas('error');
        $product->update(['brand_id' => null]);
        $this->delete("/admin/brands/{$brand->id}")->assertSessionHas('success');
        $this->assertSame(0, Brand::count());
    }

    public function test_product_form_saves_and_clears_the_brand(): void
    {
        $brand = $this->brand('Axox');
        $product = $this->product('Bike');
        $this->actingAs($this->staff());
        $data = ['category_id' => $product->category_id, 'name' => 'Bike', 'is_available' => 1];

        $this->get('/admin/products/create')->assertOk()->assertSee('Axox');
        $this->put("/admin/products/{$product->id}", $data + ['brand_id' => $brand->id])->assertSessionHasNoErrors();
        $this->assertSame($brand->id, $product->fresh()->brand_id);
        $this->get("/admin/products/{$product->id}")->assertSee('Axox');
        $this->put("/admin/products/{$product->id}", $data + ['brand_id' => 999])->assertSessionHasErrors('brand_id');
        $this->put("/admin/products/{$product->id}", $data + ['brand_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->brand_id);
    }

    public function test_the_shop_hides_the_filter_until_a_visible_product_has_a_brand(): void
    {
        $hidden = $this->branded('Hidden', $this->brand('Axox'));
        $hidden->update(['is_hidden' => true]);
        StorefrontCache::flush();

        $this->get('/en/products')->assertOk()->assertDontSee('name="brand[]"', false)->assertDontSee('brand_asc');
    }

    public function test_shoppers_filter_by_one_or_more_brands(): void
    {
        $axox = $this->brand('Axox', 'أكسوكس');
        $spirit = $this->brand('Spirit');
        $this->branded('Alpha', $axox);
        $this->branded('Bravo', $spirit);
        $this->branded('Charlie', null);

        $this->get('/en/products?brand[]=axox')->assertSee('Alpha')->assertDontSee('Bravo')->assertDontSee('Charlie');
        $this->get('/en/products?brand[]=axox&brand[]=spirit')->assertSee('Alpha')->assertSee('Bravo')->assertDontSee('Charlie');
        $this->get('/en/products?brand[]=nothing')->assertOk()->assertSee('No products found.');
        $this->get('/en/products?brand[]=')->assertOk()->assertSee('Charlie');
        $this->get('/ar/products')->assertSee('أكسوكس');
    }

    public function test_brands_offered_belong_to_the_category_but_a_ticked_one_stays(): void
    {
        $this->branded('Alpha', $this->brand('Axox'), $this->category('Cardio'));
        $this->branded('Bravo', $this->brand('Spirit'), $this->category('Strength'));

        $this->get('/en/products?category=cardio')->assertSee('value="axox"', false)->assertDontSee('value="spirit"', false);
        $this->get('/en/products?category=cardio&brand[]=spirit')->assertSee('value="spirit"', false)->assertSee('No products found.');
    }

    public function test_sorting_by_brand_puts_products_without_one_last(): void
    {
        $this->branded('Alpha', null);
        $this->branded('Bravo', $this->brand('Zeta'));
        $this->branded('Delta', $axox = $this->brand('Axox'));
        $this->branded('Charlie', $axox);

        $this->get('/en/products?sort=brand_asc')->assertSeeInOrder(['Charlie</a>', 'Delta</a>', 'Bravo</a>', 'Alpha</a>'], false);
    }
}
