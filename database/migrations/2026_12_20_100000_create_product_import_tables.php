<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk product import (CSV / Excel). Additive: no existing table changes, so `php artisan migrate`
 * is enough and existing products are untouched.
 *
 * product_imports      one uploaded file: who, mode, column mapping, status and the outcome counts.
 * product_import_rows  one row of that file: its original cells, what the preview planned and what the import did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('path')->nullable();          // private "local" disk; null once the file is removed
            $table->string('format', 10);                // csv | xlsx
            $table->string('mode', 20)->default('upsert'); // upsert | create | update
            $table->string('status', 20)->default('uploaded'); // uploaded, previewed, queued, running, completed, failed
            $table->json('headers')->nullable();
            $table->json('mapping')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->unsignedInteger('cursor')->default(0);   // last file line handled by the import job
            $table->unsignedInteger('batch')->default(0);    // job slice counter: a stale or repeated job finds no match
            $table->longText('state')->nullable();           // carried between job slices (SKUs seen, products made)
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('product_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_import_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');       // line in the file, header = 1
            $table->string('sku', 120)->nullable();
            $table->string('action', 20);                // preview plan: create, update, unchanged, skipped, duplicate, error
            $table->string('outcome', 20)->nullable();   // after import: created, updated, unchanged, skipped, duplicate, failed
            $table->json('messages')->nullable();
            $table->json('data');                        // the original cells, in file order
            $table->unsignedBigInteger('product_id')->nullable();

            $table->unique(['product_import_id', 'row_number']);
            $table->index(['product_import_id', 'action']);
            $table->index(['product_import_id', 'outcome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_import_rows');
        Schema::dropIfExists('product_imports');
    }
};
