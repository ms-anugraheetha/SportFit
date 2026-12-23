<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * The four main categories and the owner's 16 subcategories (approved 2026-12-21).
 * Arabic names are left empty: the business writes them. Each subcategory shows a bundled stock
 * photo (public/images/categories/<slug>.webp) until a photo is uploaded in Admin > Categories.
 *
 * Safe to run more than once: categories match on slug, and nothing the owner renamed, reordered
 * or hid is changed. Run alone with: php artisan db:seed --class=CategoryTreeSeeder
 */
class CategoryTreeSeeder extends Seeder
{
    /** main slug => [main name, [subcategory slug => name]] */
    public const TREE = [
        'cardio' => ['Cardio', [
            'treadmills' => 'Treadmills',
            'elliptical-cross-trainers' => 'Elliptical Cross Trainers',
            'exercise-bikes' => 'Exercise Bikes',
            'rowing-machines' => 'Rowing Machines',
            'climbmill-stepper' => 'Climbmill & Stepper',
            'fitness-subscription' => 'Fitness Subscription',
            'rebounders' => 'Rebounders',
        ]],
        'strength' => ['Strength', [
            'strength-training' => 'Strength Training',
            'crossfit-hiit' => 'CrossFit & HIIT',
        ]],
        'free-weights' => ['Free Weights', [
            'benches-racks' => 'Benches & Racks',
            'dumbbells' => 'Dumbbells',
            'kettlebells' => 'Kettlebells',
            'weight-balls-bags' => 'Weight Balls and Bags',
            'storage-racks' => 'Storage Racks',
            'weight-plates' => 'Weight Plates',
            'barbell' => 'Barbell',
        ]],
        'accessories' => ['Accessories', []],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::TREE as $mainSlug => [$mainName, $subs]) {
            $main = Category::firstOrCreate(['slug' => $mainSlug], ['name' => $mainName, 'status' => true, 'sort_order' => $order++]);

            $subOrder = 0;
            foreach ($subs as $slug => $name) {
                $sub = Category::firstOrCreate(['slug' => $slug], [
                    'parent_id' => $main->id, 'name' => $name, 'status' => true, 'sort_order' => $subOrder,
                ]);

                // An older flat category with the same slug becomes the subcategory, unless it has its own subcategories.
                if ($sub->parent_id === null && $sub->id !== $main->id && ! $sub->children()->exists()) {
                    $sub->update(['parent_id' => $main->id]);
                }
                $subOrder++;
            }
        }
    }

    /**
     * Moves a seeded product into its subcategory, but only while it still sits in a main category
     * (where the seeders first put it). A product the owner has already placed in a subcategory stays put.
     */
    public static function place(Product $product, string $subSlug): void
    {
        $target = Category::where('slug', $subSlug)->first();
        $current = $product->category()->first();

        if ($target && $current && $current->parent_id === null && $current->id !== $target->id) {
            $product->update(['category_id' => $target->id]);
        }
    }
}
