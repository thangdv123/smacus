<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 5 — Gallery sản phẩm (ảnh lấy từ thư viện media).
     */
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'media_id']);
        });

        Schema::create('product_image_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_image_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('alt')->nullable();
            $table->timestamps();

            $table->unique(['product_image_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_image_translations');
        Schema::dropIfExists('product_images');
    }
};
