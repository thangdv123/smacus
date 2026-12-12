<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ảnh OG của sản phẩm dùng chung cho cả VI và EN: chuyển từ product_translations lên products.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('og_image_id')->nullable()->after('is_active')->constrained('media')->nullOnDelete();
        });

        // Giữ ảnh đã chọn: ưu tiên bản vi, không có thì lấy bản en.
        foreach (['en', 'vi'] as $locale) {
            DB::table('product_translations')
                ->where('locale', $locale)
                ->whereNotNull('og_image_id')
                ->get(['product_id', 'og_image_id'])
                ->each(fn ($row) => DB::table('products')->where('id', $row->product_id)->update(['og_image_id' => $row->og_image_id]));
        }

        Schema::table('product_translations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('og_image_id');
        });
    }

    public function down(): void
    {
        Schema::table('product_translations', function (Blueprint $table) {
            $table->foreignId('og_image_id')->nullable()->after('seo_description')->constrained('media')->nullOnDelete();
        });

        DB::table('products')->whereNotNull('og_image_id')->get(['id', 'og_image_id'])
            ->each(fn ($row) => DB::table('product_translations')->where('product_id', $row->id)->update(['og_image_id' => $row->og_image_id]));

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('og_image_id');
        });
    }
};
