<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function staff(Role $role = Role::ProductManager): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    protected function category(string $name = 'Cardio'): Category
    {
        return Category::firstOrCreate(['slug' => strtolower($name)], ['name' => $name, 'status' => true, 'sort_order' => 0]);
    }

    protected function product(string $name = 'Treadmill', ?Category $category = null): Product
    {
        return Product::create([
            'category_id' => ($category ?? $this->category())->id,
            'name' => $name,
            'slug' => strtolower($name),
            'is_available' => true,
            'is_hidden' => false,
        ]);
    }

    protected function variant(Product $product, array $attrs = []): ProductVariant
    {
        return $product->variants()->create($attrs + [
            'price_minor' => 12500, 'stock_quantity' => 10, 'low_stock_threshold' => 5, 'is_active' => true,
        ]);
    }
}
