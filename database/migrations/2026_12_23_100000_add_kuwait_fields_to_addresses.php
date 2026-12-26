<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved customer addresses. Additive: run `php artisan migrate`, no reset needed.
     *
     * The table existed but was unused. Street and building go in address_line_1 / address_line_2, the same
     * way orders store them, and address_type holds the customer's own label (Home, Work, Gym...).
     */
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('block', 50)->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->index('user_id', 'addresses_user_idx');
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropIndex('addresses_user_idx');
            $table->dropConstrainedForeignId('area_id');
            $table->dropColumn('block');
        });
    }
};
