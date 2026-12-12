<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ảnh OG của danh mục chọn từ thư viện media: og_image (đường dẫn) -> og_image_id (media.id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_category_translations', function (Blueprint $table) {
            $table->dropColumn('og_image');
        });

        Schema::table('product_category_translations', function (Blueprint $table) {
            $table->foreignId('og_image_id')->nullable()->after('seo_description')
                ->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_category_translations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('og_image_id');
        });

        Schema::table('product_category_translations', function (Blueprint $table) {
            $table->string('og_image')->nullable()->after('seo_description');
        });
    }
};
