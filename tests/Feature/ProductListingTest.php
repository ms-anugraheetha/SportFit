<?php

namespace Tests\Feature;

use Tests\Feature\Admin\AdminTestCase;

class ProductListingTest extends AdminTestCase
{
    public function test_price_filter_uses_kwd_and_matches_any_active_variation(): void
    {
        $this->variant($this->product('Light Bench'), ['price_minor' => 12500]);
        $this->variant($this->product('Heavy Rack'), ['price_minor' => 50000]);

        $this->get('/en/products?min_price=20')->assertSee('Heavy Rack')->assertDontSee('Light Bench');
        $this->get('/en/products?max_price=20')->assertSee('Light Bench')->assertDontSee('Heavy Rack');
        $this->get('/en/products?min_price=10&max_price=60')->assertSee('Light Bench')->assertSee('Heavy Rack');
    }

    public function test_availability_filter_hides_products_without_free_stock(): void
    {
        $this->variant($this->product('Stocked Bike'), ['stock_quantity' => 4]);
        $this->variant($this->product('Empty Bike'), ['stock_quantity' => 0]);

        $this->get('/en/products?availability=in_stock')->assertSee('Stocked Bike')->assertDontSee('Empty Bike');
        $this->get('/en/products')->assertSee('Stocked Bike')->assertSee('Empty Bike');
    }

    public function test_sorting_by_price_works_in_both_directions(): void
    {
        $this->variant($this->product('Cheap Bench'), ['price_minor' => 5000]);
        $this->variant($this->product('Pricey Rack'), ['price_minor' => 90000]);

        $this->get('/en/products?sort=price_asc')->assertSeeInOrder(['Cheap Bench', 'Pricey Rack']);
        $this->get('/en/products?sort=price_desc')->assertSeeInOrder(['Pricey Rack', 'Cheap Bench']);
        $this->get('/en/products?sort=name_desc')->assertSeeInOrder(['Pricey Rack', 'Cheap Bench']);
    }

    public function test_bad_filter_values_are_rejected(): void
    {
        $this->get('/en/products?sort=bogus')->assertSessionHasErrors('sort');
        $this->get('/en/products?min_price=abc')->assertSessionHasErrors('min_price');
        $this->get('/en/products?availability=everything')->assertSessionHasErrors('availability');
    }

    public function test_category_page_shows_title_description_and_count(): void
    {
        $category = $this->category('Strength');
        $category->update(['description' => 'Racks, benches and plates.']);
        $this->product('Squat Rack', $category);
        $this->product('Spin Bike', $this->category('Cardio'));

        $this->get('/en/products?category=strength')
            ->assertOk()
            ->assertSee('Racks, benches and plates.')
            ->assertSee('1 product')
            ->assertSee('Squat Rack')
            ->assertDontSee('Spin Bike');
    }

    public function test_inactive_category_filter_shows_nothing(): void
    {
        $category = $this->category('Retired');
        $this->product('Old Machine', $category);
        $category->update(['status' => false]);

        $this->get('/en/products?category=retired')->assertDontSee('Old Machine');
    }

    public function test_show_more_returns_the_next_page_as_json(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->product("Item {$i}");
        }

        $this->get('/en/products')->assertOk()->assertSee('Show more')->assertSee('of 13');

        $this->getJson('/en/products?page=2', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonStructure(['html', 'next', 'shown'])
            ->assertJsonPath('next', null)
            ->assertJsonPath('shown', 13);
    }

    public function test_cards_offer_add_to_cart_or_choose_options(): void
    {
        $single = $this->product('Single Mat');
        $this->variant($single);
        $multi = $this->product('Dumbbell Set');
        $this->variant($multi, ['sku' => 'A']);
        $this->variant($multi, ['sku' => 'B']);

        $html = $this->get('/en/products')->assertOk()->getContent();

        $this->assertStringContainsString('Add to Cart', $html);
        $this->assertStringContainsString('Choose options', $html);
        $this->assertSame(1, substr_count($html, 'name="product_variant_id"'));
    }

    public function test_listing_renders_in_arabic_with_rtl(): void
    {
        $this->product('Bench')->update(['name_ar' => 'مقعد']);

        $this->get('/ar/products')->assertOk()->assertSee('dir="rtl"', false)->assertSee('مقعد');
    }
}
