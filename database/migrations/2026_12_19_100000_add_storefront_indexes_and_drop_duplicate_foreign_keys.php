<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peak-hours readiness, part 1. Additive and safe on existing data (run `php artisan migrate`, no reset).
     *
     * PostgreSQL does not index foreign-key columns by itself, so every "variations / images / reviews of
     * these products" lookup scanned its whole table. Measured with 1,206 products: price sorting went from
     * about 177 ms to 26 ms per request with these indexes.
     */
    private const INDEXES = [
        'product_variants' => ['product_variants_product_active_price_idx' => ['product_id', 'is_active', 'price_minor']],
        'product_images' => ['product_images_product_sort_idx' => ['product_id', 'sort_order']],
        'reviews' => ['reviews_product_status_idx' => ['product_id', 'status']],
        'review_images' => ['review_images_review_idx' => ['review_id']],
        'products' => [
            'products_category_idx' => ['category_id'],
            'products_listing_idx' => ['is_hidden', 'is_available', 'created_at'],
        ],
        'carts' => [
            'carts_user_idx' => ['user_id'],
            'carts_session_idx' => ['session_id'],
        ],
        'cart_items' => [
            'cart_items_cart_idx' => ['cart_id'],
            'cart_items_variant_idx' => ['product_variant_id'],
        ],
        'orders' => ['orders_user_idx' => ['user_id']],
        'order_items' => ['order_items_variant_idx' => ['product_variant_id']],
        'product_variant_attribute_values' => ['pvav_attribute_value_idx' => ['product_attribute_value_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach ($indexes as $name => $columns) {
                    $t->index($columns, $name);
                }
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            $this->dropDuplicateForeignKeys();
        }
    }

    /**
     * The original baseline declared most foreign keys twice (`x_fkey` and `x_fkey1`), so every insert and
     * update checked each one twice. Keep the first of each identical group; constraints that differ in any
     * way (columns, target, ON DELETE) are left alone. Nothing is lost: the kept constraint is identical.
     */
    private function dropDuplicateForeignKeys(): void
    {
        $groups = DB::select(<<<'SQL'
            select c.conrelid::regclass::text as tbl,
                   array_agg(c.conname order by c.conname) as names
            from pg_constraint c
            join pg_namespace n on n.oid = c.connamespace
            where c.contype = 'f' and n.nspname = current_schema()
            group by c.conrelid, pg_get_constraintdef(c.oid)
            having count(*) > 1
        SQL);

        foreach ($groups as $group) {
            $names = str_getcsv(trim($group->names, '{}'));
            foreach (array_slice($names, 1) as $duplicate) {
                DB::statement(sprintf('alter table %s drop constraint %s', $this->quote($group->tbl), $this->quote($duplicate)));
            }
        }
    }

    private function quote(string $identifier): string
    {
        return '"'.str_replace('"', '""', trim($identifier, '"')).'"';
    }

    public function down(): void
    {
        // Duplicate foreign keys are not recreated: they checked the same rule twice.
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach (array_keys($indexes) as $name) {
                    $t->dropIndex($name);
                }
            });
        }
    }
};
