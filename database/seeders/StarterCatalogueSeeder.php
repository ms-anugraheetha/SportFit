<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Starter catalogue: 16 cardio and strength products with the owner's photos.
 *
 * Prices, stock and descriptions are DEMO values for testing the shop. The business must replace
 * them in Admin > Products before launch. Arabic text is left empty (written by the business).
 *
 * Each product is placed in one of the owner's subcategories (Treadmills, Strength Training...).
 *
 * Safe to run more than once: products match on slug, variants on SKU, and a photo is only
 * added to a product that has no images yet. Run alone with:
 *   php artisan db:seed --class=StarterCatalogueSeeder
 */
class StarterCatalogueSeeder extends Seeder
{
    /** [slug, name, category slug, SKU, demo price in fils, demo stock, short description, flags] */
    private const PRODUCTS = [
        // Cardio
        ['axox-track-4-treadmill', 'Axox Fitness Track 4 - Home Cardio Treadmill', 'cardio', 'SF-CAR-001', 349000, 8,
            'A folding home treadmill with a touchscreen console for walking, jogging and running.', ['featured']],
        ['spirit-ct800ent-commercial-treadmill', 'Spirit Fitness CT800ENT+ Commercial Treadmill With Smart Console', 'cardio', 'SF-CAR-002', 2950000, 3,
            'A commercial-grade treadmill with a smart entertainment console, built for gyms and heavy daily use.', ['featured']],
        ['elliptical-cross-trainer', 'Elliptical Cross Trainer', 'cardio', 'SF-CAR-003', 1450000, 4,
            'A full-body, low-impact cross trainer with moving handlebars and a digital console.', []],
        ['elliptical-cross-trainer-home-use', 'Elliptical Cross Trainer (Home Use)', 'cardio', 'SF-CAR-004', 299000, 10,
            'A compact elliptical for home workouts that is easy on the knees and joints.', ['new_arrival']],
        ['hiit-trainer', 'HIIT Trainer', 'cardio', 'SF-CAR-005', 899000, 5,
            'A high-intensity interval trainer that combines stepping and climbing for short, effective workouts.', ['new_arrival']],
        ['curved-treadmill', 'Curved Treadmill', 'cardio', 'SF-CAR-006', 1650000, 3,
            'A self-powered curved treadmill: no motor, you set the pace. Ideal for sprints and HIIT.', ['best_seller']],
        ['walking-pad', 'Walking Pad', 'cardio', 'SF-CAR-007', 89000, 15,
            'A slim under-desk walking pad that keeps you moving at home or in the office.', ['best_seller']],
        ['sled-treadmill', 'Sled Treadmill', 'cardio', 'SF-CAR-008', 1250000, 4,
            'A treadmill with sled-push resistance for running, walking and power training.', ['new_arrival']],

        // Strength
        ['home-gym', 'Home Gym', 'strength', 'SF-STR-001', 425000, 6,
            'A multi-station home gym with a weight stack for chest, back, arm and leg exercises.', ['featured']],
        ['power-squat-rack', 'Power Rack & Squat Rack', 'strength', 'SF-STR-002', 275000, 7,
            'A sturdy rack for squats, bench press and pull-ups, with plate storage posts.', ['best_seller']],
        ['functional-trainer', 'Functional Trainer', 'strength', 'SF-STR-003', 1190000, 3,
            'An all-in-one rack with dual cable stacks, pull-up bar and bench for complete strength training.', ['featured']],
        ['pull-up-bar', 'Pull Up Bar', 'strength', 'SF-STR-004', 24000, 25,
            'A wall-mounted pull-up bar for chin-ups, pull-ups and hanging core work.', ['best_seller']],
        ['smith-machine', 'Smith Machine', 'strength', 'SF-STR-005', 650000, 4,
            'A guided-bar machine for safer squats, presses and lunges when training alone.', []],
        ['plate-loaded-machine', 'Plate Loaded Machine', 'strength', 'SF-STR-006', 795000, 3,
            'A plate-loaded leg machine built for heavy lower-body training in home and commercial gyms.', ['new_arrival']],
        ['selectorized-machine', 'Selectorized Machine', 'strength', 'SF-STR-007', 1350000, 2,
            'A pin-select weight stack machine for lat pulldowns and seated rows.', []],
        ['cable-machine', 'Cable Machine', 'strength', 'SF-STR-008', 1850000, 2,
            'A dual-stack cable crossover for chest flys, curls, pushdowns and functional moves.', []],
    ];

    /** Product slug => subcategory slug (CategoryTreeSeeder). */
    private const SUBCATEGORIES = [
        'axox-track-4-treadmill' => 'treadmills', 'spirit-ct800ent-commercial-treadmill' => 'treadmills',
        'curved-treadmill' => 'treadmills', 'walking-pad' => 'treadmills', 'sled-treadmill' => 'treadmills',
        'elliptical-cross-trainer' => 'elliptical-cross-trainers', 'elliptical-cross-trainer-home-use' => 'elliptical-cross-trainers',
        'hiit-trainer' => 'climbmill-stepper',
        'home-gym' => 'strength-training', 'power-squat-rack' => 'strength-training', 'functional-trainer' => 'strength-training',
        'smith-machine' => 'strength-training', 'plate-loaded-machine' => 'strength-training',
        'selectorized-machine' => 'strength-training', 'cable-machine' => 'strength-training',
        'pull-up-bar' => 'crossfit-hiit',
    ];

    public function run(): void
    {
        $this->callSilent(CategoryTreeSeeder::class);
        $categories = [
            'cardio' => Category::where('slug', 'cardio')->firstOrFail(),
            'strength' => Category::where('slug', 'strength')->firstOrFail(),
        ];

        $disk = Storage::disk(config('sportfit.images.disk'));

        foreach (self::PRODUCTS as [$slug, $name, $categorySlug, $sku, $price, $stock, $short, $flags]) {
            $product = Product::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'category_id' => $categories[$categorySlug]->id,
                'short_description' => $short,
                'description' => $short."\n\nDemo description: the full product details, specifications and warranty will be added by SportFit.",
                'dispatch_time' => '2-3 days',
                'image_alt' => $name,
                'is_available' => true,
                'is_hidden' => false,
                'featured' => in_array('featured', $flags, true),
                'best_seller' => in_array('best_seller', $flags, true),
                'new_arrival' => in_array('new_arrival', $flags, true),
            ]);

            ProductVariant::firstOrCreate(['sku' => $sku], [
                'product_id' => $product->id,
                'price_minor' => $price,
                'stock_quantity' => $stock,
                'low_stock_threshold' => 2,
                'is_active' => true,
            ]);

            CategoryTreeSeeder::place($product, self::SUBCATEGORIES[$slug]);

            $photo = database_path("seeders/images/starter/{$slug}.jpg");

            if (is_file($photo) && ! ProductImage::where('product_id', $product->id)->exists()) {
                $path = "products/{$product->id}/{$slug}.jpg";
                $disk->put($path, file_get_contents($photo));

                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $path,
                    'alt_text' => $name,
                    'sort_order' => 1,
                    'is_primary' => true,
                ]);
            }
        }
    }
}
