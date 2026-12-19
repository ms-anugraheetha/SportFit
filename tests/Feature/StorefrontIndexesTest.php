<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Peak-hours readiness: the storefront's lookups must stay indexed as the catalogue grows. */
class StorefrontIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_lookup_columns_are_indexed(): void
    {
        $expected = [
            'product_variants' => ['product_id', 'is_active', 'price_minor'],
            'product_images' => ['product_id', 'sort_order'],
            'reviews' => ['product_id', 'status'],
            'review_images' => ['review_id'],
            'products' => ['category_id'],
            'carts' => ['session_id'],
            'cart_items' => ['cart_id'],
            'orders' => ['user_id'],
        ];

        foreach ($expected as $table => $columns) {
            $indexed = collect(Schema::getIndexes($table))->pluck('columns')->map(fn ($c) => implode(',', $c));
            $this->assertTrue($indexed->contains(implode(',', $columns)), "Missing index on {$table}(".implode(', ', $columns).')');
        }
    }

    public function test_no_foreign_key_is_declared_twice(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Duplicate foreign keys only existed in the PostgreSQL baseline.');
        }

        $duplicates = DB::select("select conrelid::regclass::text as tbl from pg_constraint where contype = 'f'
            group by conrelid, pg_get_constraintdef(oid) having count(*) > 1");

        $this->assertSame([], $duplicates);
    }
}
