<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hero_banners', function (Blueprint $table) {
            $table->id();
            $table->string('desktop_image')->nullable();
            $table->string('mobile_image')->nullable();
            $table->string('video')->nullable();          // MP4/WebM; desktop_image is then its poster
            $table->string('video_mobile')->nullable();   // optional lighter or portrait cut for phones
            $table->string('title')->nullable();
            $table->string('title_ar')->nullable();
            $table->text('subtitle')->nullable();
            $table->text('subtitle_ar')->nullable();
            $table->string('button_text', 100)->nullable();
            $table->string('button_text_ar', 100)->nullable();
            $table->string('button_url')->nullable();
            $table->boolean('is_active')->nullable()->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hero_banners');
    }
};
