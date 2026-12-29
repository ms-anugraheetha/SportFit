<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Second login step for staff (approved 2026-12-29). Empty until a staff member connects an authenticator app.
 * Additive: `php artisan migrate` is enough.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();          // encrypted with APP_KEY
            $table->text('two_factor_backup_codes')->nullable();    // hashes only
            $table->timestamp('two_factor_enabled_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();   // a code works once
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_backup_codes', 'two_factor_enabled_at', 'two_factor_last_step']);
        });
    }
};
