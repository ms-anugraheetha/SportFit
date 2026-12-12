<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fast "contains" search (ILIKE '%text%') on product and category names, for 1,000+ products.
 * PostgreSQL only; other databases (the SQLite test database) skip it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX IF NOT EXISTS products_name_trgm ON products USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS products_name_ar_trgm ON products USING gin (name_ar gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS product_variants_sku_trgm ON product_variants USING gin (sku gin_trgm_ops)');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS products_name_trgm');
        DB::statement('DROP INDEX IF EXISTS products_name_ar_trgm');
        DB::statement('DROP INDEX IF EXISTS product_variants_sku_trgm');
    }
};
