<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            // Mã dùng ở giao diện public (header, footer…). Menu hệ thống: xem Menu::SYSTEM_MENUS.
            $table->string('key', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->string('type', 30); // App\Enums\MenuItemType
            $table->nullableMorphs('linkable'); // trang / danh mục / sản phẩm / bài viết được trỏ tới
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('show_children')->default(false); // tự liệt kê danh mục con
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_item_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5)->index();
            $table->string('label', 150)->nullable(); // trống = lấy tên của mục được trỏ tới
            $table->string('url', 1000)->nullable();  // chỉ dùng cho loại "Liên kết tự nhập"
            $table->boolean('is_visible')->default(true);

            $table->unique(['menu_item_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_translations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
    }
};
