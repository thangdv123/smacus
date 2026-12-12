<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Cây danh mục tin mặc định theo CLAUDE.md mục 6:
 *   Tin tức / News → Kiến thức / Guides, Công trình / Projects, Ứng dụng / Applications
 *
 *   php artisan db:seed --class=NewsCategorySeeder
 *
 * Chỉ tạo khi bảng còn trống (không ghi đè danh mục đã có).
 */
class NewsCategorySeeder extends Seeder
{
    private const TREE = [
        'vi' => ['name' => 'Tin tức', 'slug' => 'tin-tuc'],
        'en' => ['name' => 'News', 'slug' => 'news'],
        'children' => [
            ['vi' => ['name' => 'Kiến thức', 'slug' => 'kien-thuc'], 'en' => ['name' => 'Guides', 'slug' => 'guides']],
            ['vi' => ['name' => 'Công trình', 'slug' => 'cong-trinh'], 'en' => ['name' => 'Projects', 'slug' => 'projects']],
            ['vi' => ['name' => 'Ứng dụng', 'slug' => 'ung-dung'], 'en' => ['name' => 'Applications', 'slug' => 'applications']],
        ],
    ];

    public function run(): void
    {
        if (NewsCategory::withTrashed()->exists()) {
            $this->command?->warn('Đã có danh mục tin, bỏ qua (không ghi đè).');

            return;
        }

        DB::transaction(function (): void {
            $root = $this->create(self::TREE, null, 1);

            foreach (self::TREE['children'] as $index => $child) {
                $this->create($child, $root->getKey(), $index + 1);
            }
        });

        $this->command?->info('Đã tạo cây danh mục tin mặc định (4 danh mục).');
    }

    private function create(array $node, ?int $parentId, int $sort): NewsCategory
    {
        $category = new NewsCategory(['parent_id' => $parentId, 'sort_order' => $sort, 'is_active' => true]);

        foreach (['vi', 'en'] as $locale) {
            $category->translateOrNew($locale)->fill([...$node[$locale], 'is_published' => true]);
        }

        $category->save();

        return $category;
    }
}
