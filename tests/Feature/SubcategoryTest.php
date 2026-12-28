<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Tests\Feature\Admin\AdminTestCase;

/** Subcategories (approved 2026-12-21): two levels, Category > Subcategory. */
class SubcategoryTest extends AdminTestCase
{
    private function sub(string $name, Category $parent, array $extra = []): Category
    {
        return Category::create(['parent_id' => $parent->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'status' => true] + $extra);
    }

    // Admin

    public function test_admin_can_create_a_subcategory_and_the_list_shows_it_under_its_parent(): void
    {
        $cardio = $this->category('Cardio');
        $this->category('Strength');
        $staff = $this->staff();

        $this->actingAs($staff)->post('/admin/categories', ['name' => 'Treadmills', 'parent_id' => $cardio->id, 'status' => 1])
            ->assertRedirect('/admin/categories');

        $treadmills = Category::where('slug', 'treadmills')->firstOrFail();
        $this->assertSame($cardio->id, $treadmills->parent_id);

        $this->actingAs($staff)->get('/admin/categories')->assertOk()
            ->assertSeeInOrder(['Cardio', 'Treadmills', 'Strength'])
            ->assertSee('subcategory of Cardio');
        $this->actingAs($staff)->get("/admin/categories/create?parent={$cardio->id}")->assertOk()->assertSee('None (main category)');
    }

    public function test_only_two_levels_are_allowed(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $staff = $this->staff();

        // A subcategory cannot be a parent.
        $this->actingAs($staff)->post('/admin/categories', ['name' => 'Folding', 'parent_id' => $treadmills->id])
            ->assertSessionHasErrors('parent_id');

        // A category cannot be its own parent.
        $strength = $this->category('Strength');
        $this->actingAs($staff)->put("/admin/categories/{$strength->id}", ['name' => 'Strength', 'parent_id' => $strength->id])
            ->assertSessionHasErrors('parent_id');

        // A main category with subcategories cannot move under another category.
        $this->actingAs($staff)->put("/admin/categories/{$cardio->id}", ['name' => 'Cardio', 'parent_id' => $strength->id])
            ->assertSessionHasErrors('parent_id');
        $this->assertNull($cardio->fresh()->parent_id);
    }

    public function test_a_main_category_with_subcategories_cannot_be_deleted(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);

        $this->actingAs($this->staff())->delete("/admin/categories/{$cardio->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($cardio);

        $this->actingAs($this->staff())->delete("/admin/categories/{$treadmills->id}");
        $this->assertSoftDeleted($treadmills);
    }

    public function test_product_form_groups_subcategories_and_admin_filter_includes_them(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $this->product('Walking Pad', $treadmills);
        $this->product('Old Bike', $cardio);
        $this->product('Bench', $this->category('Strength'));
        $staff = $this->staff();

        $this->actingAs($staff)->get('/admin/products/create')->assertOk()->assertSeeInOrder(['Cardio', '↳ Treadmills', 'Strength']);
        $this->actingAs($staff)->get("/admin/products?category={$cardio->id}")->assertOk()
            ->assertSee('Walking Pad')->assertSee('Old Bike')->assertDontSee('Bench')
            ->assertSee('Cardio &gt; Treadmills', false);
    }

    // Storefront

    public function test_main_category_page_shows_all_its_products_and_the_type_menu_lists_subcategories(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $this->sub('Rebounders', $cardio);                       // no products: not shown on the shop
        $this->product('Walking Pad', $treadmills);
        $this->product('Jump Rope', $cardio);
        $this->product('Bench', $this->category('Strength'));

        $this->get('/en/products?category=cardio')->assertOk()
            ->assertSee('data-category="treadmills"', false)
            ->assertSee('/images/categories/treadmills.webp', false)
            ->assertSee('<input type="hidden" name="category" value="cardio">', false)
            ->assertDontSee('Rebounders')
            ->assertSee('Walking Pad')->assertSee('Jump Rope')->assertDontSee('Bench');
    }

    public function test_subcategory_page_shows_only_its_products_with_a_breadcrumb_to_the_parent(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $this->product('Walking Pad', $treadmills);
        $this->product('Jump Rope', $cardio);

        $this->get('/en/products?category=treadmills')->assertOk()
            ->assertSee('Walking Pad')->assertDontSee('Jump Rope')
            ->assertSee('category=cardio', false);
    }

    public function test_hiding_a_main_category_hides_its_subcategories(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $this->product('Walking Pad', $treadmills);
        $cardio->update(['status' => false]);

        $this->get('/en/products?category=treadmills')->assertOk()->assertDontSee('Walking Pad');
        $this->get('/en/products?category=cardio')->assertOk()->assertDontSee('Walking Pad');
        $this->get('/en/products')->assertDontSee('data-category="treadmills"', false);
    }

    public function test_type_filter_nests_subcategories_and_product_page_has_a_breadcrumb(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio, ['name_ar' => 'أجهزة المشي']);
        $this->product('Walkpad', $treadmills);

        // Type entries are links that open the category at once (no Apply), keeping other filters.
        $this->get('/en/products?sort=price_asc&page=2')->assertSeeInOrder(['data-category="cardio"', 'data-category="treadmills"'], false)
            ->assertSee('products?sort=price_asc&amp;category=treadmills', false)
            ->assertDontSee('name="category" value="', false);
        $this->get('/en/products/walkpad')->assertOk()
            ->assertSeeInOrder(['Home', 'Cardio', 'Treadmills', 'Walkpad']);
        $this->get('/ar/products/walkpad')->assertOk()->assertSee('أجهزة المشي');
    }

    public function test_homepage_tiles_are_main_categories_only(): void
    {
        $cardio = $this->category('Cardio');
        $treadmills = $this->sub('Treadmills', $cardio);
        $product = $this->product('Walking Pad', $treadmills);
        $product->update(['featured' => true]);
        $this->variant($product);

        $this->get('/en')->assertOk()
            ->assertSee('category=cardio', false)
            ->assertDontSee('category=treadmills', false)
            ->assertSee("tab === '{$cardio->id}'", false);
    }

    public function test_header_has_a_home_link_and_promo_panels_have_photos(): void
    {
        $this->get('/en/products')->assertOk()->assertSeeInOrder(['>Home</a>', '>Shop</a>'], false);
        // Both panels are hidden for launch and come back with quote requests, which are off by default.
        $this->get('/en')->assertOk()
            ->assertDontSee('images/promo/home-gym.webp', false)
            ->assertDontSee('images/promo/commercial-gym.webp', false);

        \App\Models\Setting::put('quotes_enabled', '1');
        $this->get('/en')->assertOk()
            ->assertSee('images/promo/home-gym.webp', false)
            ->assertSee('images/promo/commercial-gym.webp', false)
            ->assertSee('md:h-[calc(100svh-8rem)]', false);
        $this->assertFileExists(public_path('images/promo/home-gym.webp'));
        $this->assertFileExists(public_path('images/promo/commercial-gym.webp'));
    }
}
