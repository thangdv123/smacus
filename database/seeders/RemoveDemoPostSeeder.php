<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * Xóa các bài viết demo do DemoPostSeeder tạo (slug vi "mau-demo-tin-…"):
 *   php artisan db:seed --class=RemoveDemoPostSeeder
 *
 * Ảnh trong thư viện media và sản phẩm KHÔNG bị xóa.
 */
class RemoveDemoPostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = Post::withTrashed()
            ->whereTranslationLike('slug', DemoPostSeeder::SLUG_PREFIX.'%', 'vi')
            ->get();

        $posts->each->forceDelete(); // bản dịch + liên kết sản phẩm xóa theo khóa ngoại

        if ($posts->isNotEmpty()) {
            $this->command?->info("Đã xóa {$posts->count()} bài viết demo.");
        }
    }
}
