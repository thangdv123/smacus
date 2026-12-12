<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Tạo các trang hệ thống còn thiếu (theo Page::SYSTEM_PAGES). Không ghi đè trang đã có.
 *   php artisan db:seed --class=PageSeeder
 *
 * Nội dung để trống, CHƯA xuất bản: chủ dự án tự viết nội dung thật rồi bật xuất bản.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $created = 0;

        foreach (Page::SYSTEM_PAGES as $key => [$titleVi, $titleEn, $slugVi, $slugEn]) {
            if (Page::withTrashed()->where('key', $key)->exists()) {
                continue;
            }

            $page = new Page(['key' => $key]);
            $page->translateOrNew('vi')->fill(['title' => $titleVi, 'slug' => $slugVi, 'is_published' => false]);
            $page->translateOrNew('en')->fill(['title' => $titleEn, 'slug' => $slugEn, 'is_published' => false]);
            $page->save();
            $created++;
        }

        $this->command?->info("Đã tạo {$created} trang hệ thống (chưa xuất bản, chưa có nội dung).");
    }
}
