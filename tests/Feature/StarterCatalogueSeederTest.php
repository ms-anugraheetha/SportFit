<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\CategoryTreeSeeder;
use Database\Seeders\DemoCatalogueSeeder;
use Database\Seeders\StarterCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StarterCatalogueSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_sixteen_priced_products_each_with_a_main_photo(): void
    {
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);

        $this->seed(StarterCatalogueSeeder::class);

        $this->assertSame(16, Product::count());
        $this->assertSame(16, ProductVariant::where('price_minor', '>', 0)->where('stock_quantity', '>', 0)->count());
        $this->assertSame(16, ProductImage::where('is_primary', true)->count());

        foreach (ProductImage::all() as $image) {
            Storage::disk('public')->assertExists($image->image);
        }

        $this->get('/en/products/walking-pad')->assertOk()->assertSee('Walking Pad');
    }

    public function test_running_it_twice_does_not_duplicate_anything(): void
    {
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);

        $this->seed(StarterCatalogueSeeder::class);
        $this->seed(StarterCatalogueSeeder::class);

        $this->assertSame(16, Product::count());
        $this->assertSame(16, ProductVariant::count());
        $this->assertSame(16, ProductImage::count());
    }

    public function test_category_tree_has_four_main_categories_and_sixteen_subcategories_with_photos(): void
    {
        $this->seed(CategoryTreeSeeder::class);
        $this->seed(CategoryTreeSeeder::class);   // safe to run twice

        $this->assertSame(['cardio', 'strength', 'free-weights', 'accessories'], Category::topLevel()->ordered()->pluck('slug')->all());
        $this->assertSame(16, Category::whereNotNull('parent_id')->count());
        $this->assertSame(['strength-training', 'crossfit-hiit'], Category::where('slug', 'strength')->first()->children()->ordered()->pluck('slug')->all());

        foreach (Category::whereNotNull('parent_id')->get() as $sub) {
            $this->assertFileExists(public_path("images/categories/{$sub->slug}.webp"));
            $this->assertTrue($sub->display_image_is_photo);
        }
    }

    public function test_starter_and_demo_products_are_placed_in_subcategories_and_all_have_photos(): void
    {
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);

        $this->seed(DemoCatalogueSeeder::class);
        $this->seed(StarterCatalogueSeeder::class);

        $in = fn (string $slug) => Product::where('slug', $slug)->first()->category->slug;
        $this->assertSame('treadmills', $in('walking-pad'));
        $this->assertSame('climbmill-stepper', $in('hiit-trainer'));
        $this->assertSame('strength-training', $in('power-squat-rack'));
        $this->assertSame('crossfit-hiit', $in('pull-up-bar'));
        $this->assertSame('exercise-bikes', $in('spin-bike-pro'));
        $this->assertSame('benches-racks', $in('adjustable-bench'));
        $this->assertSame('accessories', $in('yoga-mat'));

        $this->assertSame(22, Product::count());
        $this->assertSame(0, Product::doesntHave('images')->count());

        // A product the owner moved elsewhere is not moved back.
        $pad = Product::where('slug', 'walking-pad')->first();
        $pad->update(['category_id' => Category::where('slug', 'rebounders')->value('id')]);
        $this->seed(StarterCatalogueSeeder::class);
        $this->assertSame('rebounders', $in('walking-pad'));
    }
}
