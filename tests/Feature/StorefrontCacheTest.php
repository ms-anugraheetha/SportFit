<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminTestCase;

/** Peak-hours readiness, part 3: cached storefront data must never hide an admin edit or a stock change. */
class StorefrontCacheTest extends AdminTestCase
{
    public function test_repeat_homepage_visits_skip_the_cached_queries(): void
    {
        $this->variant($this->product('Bench'));
        $this->get('/en')->assertOk();   // warms the cache

        DB::enableQueryLog();
        $this->get('/en')->assertOk();
        $queries = collect(DB::getQueryLog())->pluck('query');

        $this->assertFalse($queries->contains(fn ($q) => str_contains($q, '"settings"')), 'settings were read again');
        $this->assertFalse($queries->contains(fn ($q) => str_contains($q, 'from "categories"')), 'categories were read again');
        $this->assertFalse($queries->contains(fn ($q) => str_contains($q, 'from "products"')), 'homepage shelves were read again');
    }

    public function test_cached_pages_work_with_a_serializing_cache_store(): void
    {
        // Redis (production) serializes values and only allows the classes in cache.serializable_classes;
        // the in-memory test store does not. The file store behaves like Redis here.
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::flush();
        $this->variant($this->product('Bench'));
        \App\Models\Product::where('slug', 'bench')->update(['featured' => true]);

        foreach (['/en', '/en/products', '/ar'] as $uri) {
            $this->get($uri)->assertOk();   // first visit fills the cache
            $this->get($uri)->assertOk()->assertSee('Bench');   // second visit reads it back
        }

        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_shop_details_saved_in_admin_show_on_the_next_page(): void
    {
        $this->get('/en')->assertOk()->assertDontSee('2222 3333');

        $this->actingAs($this->staff(Role::Owner))->put('/admin/settings', [
            'max_product_images' => 8, 'shop_phone' => '2222 3333',
        ])->assertRedirect();

        $this->get('/en')->assertSee('2222 3333');
    }

    public function test_a_category_added_in_admin_shows_at_once(): void
    {
        $this->get('/en')->assertOk()->assertDontSee('Rowing Machines');

        $this->actingAs($this->staff())->post('/admin/categories', ['name' => 'Rowing Machines', 'status' => 1])
            ->assertRedirect();

        $this->get('/en')->assertSee('Rowing Machines');
        $this->get('/en/products')->assertSee('Rowing Machines');
    }

    public function test_stock_on_the_product_page_is_never_cached(): void
    {
        $product = $this->product('Bench');
        $variant = $this->variant($product, ['stock_quantity' => 3]);
        $stock = fn ($product) => $product->variants->first()->available_quantity;
        $this->get('/en/products/bench')->assertOk()->assertViewHas('product', fn ($p) => $stock($p) === 3);

        // A checkout elsewhere uses the last units (not an admin action, so nothing is flushed).
        DB::table('product_variants')->where('id', $variant->id)->update(['reserved_quantity' => 3]);

        $this->get('/en/products/bench')->assertViewHas('product', fn ($p) => $stock($p) === 0);
    }

    public function test_settings_written_outside_admin_are_read_back_at_once(): void
    {
        $this->assertSame('fallback', Setting::get('shop_name', 'fallback'));
        Setting::put('shop_name', 'SportFit Kuwait');
        $this->assertSame('SportFit Kuwait', Setting::get('shop_name'));
    }
}
