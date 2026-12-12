<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;

class CategoryTest extends AdminTestCase
{
    public function test_product_manager_can_create_a_category_with_arabic_name(): void
    {
        $this->actingAs($this->staff())->post('/admin/categories', [
            'name' => 'Free Weights', 'name_ar' => 'أوزان حرة', 'sort_order' => 3, 'status' => 1,
        ])->assertRedirect('/admin/categories');

        $category = Category::where('slug', 'free-weights')->firstOrFail();
        $this->assertSame('أوزان حرة', $category->name_ar);
        $this->assertTrue($category->status);
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $user = $this->staff();
        $this->actingAs($user)->post('/admin/categories', ['name' => 'Bikes']);
        $this->actingAs($user)->post('/admin/categories', ['name' => 'Bikes']);

        $this->assertEqualsCanonicalizing(['bikes', 'bikes-2'], Category::pluck('slug')->all());
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = $this->category();
        $this->product('Treadmill', $category);

        $this->actingAs($this->staff())->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($category);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = $this->category();

        $this->actingAs($this->staff())->delete("/admin/categories/{$category->id}");

        $this->assertSoftDeleted($category);
    }

    public function test_order_staff_cannot_manage_the_catalogue(): void
    {
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();
        $this->actingAs($staff)->get('/admin/products')->assertForbidden();
        $this->actingAs($staff)->post('/admin/categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_owner_can_open_catalogue_pages(): void
    {
        $owner = $this->staff(Role::Owner);

        foreach (['/admin', '/admin/categories', '/admin/categories/create', '/admin/attributes', '/admin/products', '/admin/products/create'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
