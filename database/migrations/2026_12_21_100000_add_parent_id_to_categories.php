<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subcategories (approved 2026-12-21): two levels only, Category > Subcategory.
 * A main category has parent_id null; a subcategory points at a main category.
 * Additive: `php artisan migrate` is enough, existing categories become main categories.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')
                ->constrained('categories')->restrictOnDelete();
            $table->index(['parent_id', 'sort_order'], 'categories_parent_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_parent_sort_idx');
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
