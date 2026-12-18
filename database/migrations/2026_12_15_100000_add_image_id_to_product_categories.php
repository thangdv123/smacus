<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ảnh đại diện danh mục sản phẩm (dùng chung VI/EN): hiện ở băng chuyền danh mục trang chủ,
 * và làm ảnh chia sẻ dự phòng khi bản dịch chưa có ảnh OG.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->foreignId('image_id')->nullable()->after('parent_id')->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_id');
        });
    }
};
