<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 6 — Giá trị thuộc tính của từng sản phẩm (vd: Size = 18mm).
     */
    public function up(): void
    {
        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // restrict: không xóa được thuộc tính đang được sản phẩm dùng.
            $table->foreignId('attribute_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'attribute_id']);
        });

        Schema::create('product_attribute_value_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_attribute_value_id')->constrained(indexName: 'pav_translations_pav_id_foreign')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('value');
            $table->timestamps();

            $table->unique(['product_attribute_value_id', 'locale'], 'pav_translations_pav_id_locale_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attribute_value_translations');
        Schema::dropIfExists('product_attribute_values');
    }
};
