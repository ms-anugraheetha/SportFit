<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Indexes for the dashboard's date-range, status and join queries. Additive and safe to run on existing data. */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('created_at', 'orders_created_at_idx');
            $table->index(['order_status', 'created_at'], 'orders_status_created_idx');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->index('order_id', 'order_items_order_idx');
            $table->index('product_id', 'order_items_product_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->index('order_id', 'payments_order_idx');
            $table->index(['status', 'paid_at'], 'payments_status_paid_idx');
        });
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->index('order_id', 'order_status_history_order_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            // New / returning buyers compare lower-cased emails.
            DB::statement('create index orders_email_lower_idx on orders (lower(email))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('drop index if exists orders_email_lower_idx');
        }
        Schema::table('order_status_history', fn (Blueprint $t) => $t->dropIndex('order_status_history_order_idx'));
        Schema::table('payments', function (Blueprint $t) { $t->dropIndex('payments_order_idx'); $t->dropIndex('payments_status_paid_idx'); });
        Schema::table('order_items', function (Blueprint $t) { $t->dropIndex('order_items_order_idx'); $t->dropIndex('order_items_product_idx'); });
        Schema::table('orders', function (Blueprint $t) { $t->dropIndex('orders_created_at_idx'); $t->dropIndex('orders_status_created_idx'); });
    }
};
