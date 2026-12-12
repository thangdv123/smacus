<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

/**
 * Xóa toàn bộ dữ liệu demo do DemoCatalogSeeder tạo:
 *   php artisan db:seed --class=RemoveDemoCatalogSeeder
 *
 * Chỉ xóa: sản phẩm mã "MAU-…", danh mục slug "mau-demo-…", thuộc tính tên "[MẪU] …" không còn sản phẩm nào dùng.
 * Ảnh trong thư viện media KHÔNG bị xóa.
 */
class RemoveDemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::withTrashed()->where('code', 'like', DemoCatalogSeeder::CODE_PREFIX.'%')->get();
        $products->each->forceDelete(); // gallery + thuộc tính của SP xóa theo khóa ngoại

        $categories = ProductCategory::withTrashed()
            ->whereTranslationLike('slug', DemoCatalogSeeder::CATEGORY_SLUG_PREFIX.'%', 'vi')
            ->get()
            ->filter(fn (ProductCategory $category): bool => ! $category->hasProducts());
        $categories->each->forceDelete();

        $attributes = Attribute::whereTranslationLike('name', '[MẪU]%', 'vi')->get()
            ->reject(fn (Attribute $attribute): bool => $attribute->isInUse());
        $attributes->each->delete();

        if ($products->isNotEmpty() || $categories->isNotEmpty()) {
            $this->command?->info("Đã xóa demo: {$products->count()} sản phẩm, {$categories->count()} danh mục.");
        }
    }
}
