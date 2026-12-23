<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Local development only: a small sample catalogue so the admin and store have something to show.
 * Safe to run more than once (matched on slug / SKU). Arabic fields are left empty on purpose.
 * Products go into the owner's subcategories (CategoryTreeSeeder) and get a stock photo when they have none.
 */
class DemoCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        \App\Models\HeroBanner::firstOrCreate(['title' => 'Train at home like a pro'], [
            'title_ar' => 'تمرن في المنزل كالمحترفين',
            'subtitle' => 'Premium fitness equipment, delivered across Kuwait.',
            'subtitle_ar' => 'معدات لياقة بدنية فاخرة تصلك في جميع أنحاء الكويت.',
            'button_text' => 'Shop now', 'button_text_ar' => 'تسوق الآن', 'button_url' => '/products',
            'is_active' => true, 'sort_order' => 0,
        ]);

        $weight = ProductAttribute::firstOrCreate(['name' => 'Weight'], ['name_ar' => 'الوزن', 'sort_order' => 1]);
        $colour = ProductAttribute::firstOrCreate(['name' => 'Colour'], ['name_ar' => 'اللون', 'sort_order' => 2]);

        $weights = [];
        foreach (['5 kg', '10 kg', '20 kg'] as $i => $value) {
            $weights[$value] = $weight->values()->firstOrCreate(['value' => $value], ['sort_order' => $i]);
        }
        $colours = [];
        foreach ([['Black', 'أسود'], ['Red', 'أحمر']] as $i => [$value, $ar]) {
            $colours[$value] = $colour->values()->firstOrCreate(['value' => $value], ['value_ar' => $ar, 'sort_order' => $i]);
        }

        $categories = [];
        $this->callSilent(CategoryTreeSeeder::class);
        foreach (['cardio', 'strength', 'free-weights', 'accessories'] as $slug) {
            $categories[$slug] = Category::where('slug', $slug)->firstOrFail();
        }

        $products = [
            ['Folding Treadmill', 'cardio', [[null, 'TRD-100', 249000, 6]]],
            ['Spin Bike Pro', 'cardio', [[null, 'BIKE-200', 175500, 3]]],
            ['Adjustable Bench', 'strength', [[null, 'BENCH-01', 64900, 12]]],
            ['Rubber Dumbbell', 'free-weights', [
                ['5 kg', 'DB-5', 9500, 40],
                ['10 kg', 'DB-10', 17500, 25],
                ['20 kg', 'DB-20', 33000, 0],
            ]],
            ['Yoga Mat', 'accessories', [
                ['Black', 'MAT-BLK', 6500, 30, 'Black'],
                ['Red', 'MAT-RED', 6500, 4, 'Red'],
            ]],
            ['Resistance Band Set', 'accessories', [[null, 'BAND-SET', 8250, 18]]],
        ];

        // Subcategory for each demo product (Yoga Mat and the band set stay in Accessories, which has none yet).
        $subcategories = [
            'folding-treadmill' => 'treadmills', 'spin-bike-pro' => 'exercise-bikes',
            'adjustable-bench' => 'benches-racks', 'rubber-dumbbell' => 'dumbbells',
        ];
        $disk = Storage::disk(config('sportfit.images.disk'));

        foreach ($products as [$name, $categorySlug, $variants]) {
            $product = Product::firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'category_id' => $categories[$categorySlug]->id, 'is_available' => true, 'dispatch_time' => '2-3 days', 'featured' => in_array($name, ['Folding Treadmill', 'Rubber Dumbbell']), 'new_arrival' => in_array($name, ['Spin Bike Pro', 'Yoga Mat']), 'best_seller' => in_array($name, ['Adjustable Bench', 'Resistance Band Set'])]
            );

            foreach ($variants as $row) {
                [$label, $sku, $price, $stock] = $row;

                $variant = ProductVariant::firstOrCreate(
                    ['sku' => $sku],
                    ['product_id' => $product->id, 'price_minor' => $price, 'stock_quantity' => $stock, 'low_stock_threshold' => 5, 'is_active' => true]
                );

                if ($label !== null && $variant->attributeValues()->doesntExist()) {
                    $value = $weights[$label] ?? $colours[$label];
                    $variant->attributeValues()->sync([$value->id]);
                }
            }

            if (isset($subcategories[$product->slug])) {
                CategoryTreeSeeder::place($product, $subcategories[$product->slug]);
            }

            // Stock photo (Unsplash, see docs/IMAGE_CREDITS.md), only for a product that has no images yet.
            $photo = database_path("seeders/images/demo/{$product->slug}.jpg");
            if (is_file($photo) && ! ProductImage::where('product_id', $product->id)->exists()) {
                $path = "products/{$product->id}/{$product->slug}.jpg";
                $disk->put($path, file_get_contents($photo));
                ProductImage::create([
                    'product_id' => $product->id, 'image' => $path, 'alt_text' => $name, 'sort_order' => 1, 'is_primary' => true,
                ]);
            }
        }
    }
}
