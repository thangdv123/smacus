<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thuộc tính sản phẩm do admin tự quản lý (Chất liệu, Size, Độ dày, MOQ…).
 * Không có cột đơn vị: giá trị gõ tự do ở từng sản phẩm (Module 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('attribute_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['attribute_id', 'locale']);
            $table->unique(['locale', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_translations');
        Schema::dropIfExists('attributes');
    }
};
