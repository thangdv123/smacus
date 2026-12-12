<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\NewsCategory;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dữ liệu DEMO: 15 bài viết (5 Kiến thức, 5 Công trình, 5 Ứng dụng), ảnh bìa lấy từ thư viện media,
 * gắn sản phẩm liên quan nếu có sản phẩm.
 *
 *   php artisan db:seed --class=DemoPostSeeder        (tạo lại demo)
 *   php artisan db:seed --class=RemoveDemoPostSeeder  (xóa demo)
 *
 * Tiêu đề/nội dung đều có tiền tố [MẪU] / [SAMPLE]; nội dung là chữ giữ chỗ, KHÔNG phải thông tin thật.
 * Chỉ đụng tới bài có slug "mau-demo-tin-…".
 */
class DemoPostSeeder extends Seeder
{
    public const SLUG_PREFIX = 'mau-demo-tin-';

    /** slug danh mục => tiêu đề [vi, en] */
    private const POSTS = [
        'kien-thuc' => [
            ['Tấm ốp tường nano là gì?', 'What is a nano wall panel?'],
            ['Cách chọn tấm ốp tường cho phòng khách', 'How to choose wall panels for a living room'],
            ['Tấm lam sóng khác tấm ốp phẳng thế nào?', 'Fluted panels vs. flat panels: what is the difference?'],
            ['Những lưu ý khi bảo quản tấm nhựa nội thất', 'Tips for storing interior plastic panels'],
            ['Hỏi đáp: vệ sinh tấm ốp như thế nào?', 'FAQ: how to clean wall panels?'],
        ],
        'cong-trinh' => [
            ['Công trình nhà phố ốp tường phòng khách', 'Townhouse living room wall cladding project'],
            ['Công trình căn hộ chung cư ốp lam sóng', 'Apartment fluted panel project'],
            ['Công trình showroom ốp trần', 'Showroom ceiling panel project'],
            ['Công trình văn phòng ốp tường nano', 'Office nano wall panel project'],
            ['Công trình quán cà phê phong cách hiện đại', 'Modern-style café project'],
        ],
        'ung-dung' => [
            ['Ứng dụng tấm ốp cho phòng ngủ', 'Wall panels for bedrooms'],
            ['Ứng dụng lam sóng trang trí vách tivi', 'Fluted panels for TV feature walls'],
            ['Ứng dụng tấm ốp trần cho nhà bếp', 'Ceiling panels for kitchens'],
            ['Ứng dụng phào nẹp hoàn thiện góc cạnh', 'Using trims to finish corners and edges'],
            ['Ứng dụng tấm ốp cho khách sạn, nhà hàng', 'Wall panels for hotels and restaurants'],
        ],
    ];

    public function run(): void
    {
        $categories = NewsCategory::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'vi')->whereIn('slug', array_keys(self::POSTS)))
            ->with('translations')
            ->get()
            ->keyBy(fn (NewsCategory $category): string => $category->translate('vi')->slug);

        if ($categories->isEmpty()) {
            $this->command?->error('Chưa có danh mục tin (kien-thuc, cong-trinh, ung-dung). Chạy NewsCategorySeeder trước.');

            return;
        }

        $fallbackCategory = $categories->first();
        $images = Media::query()->where('mime_type', 'like', 'image/%')->orderBy('id')->pluck('id')->all();
        // Chỉ gắn sản phẩm demo (mã "MAU-…") để không lẫn vào dữ liệu thật.
        $products = Product::query()->where('code', 'like', DemoCatalogSeeder::CODE_PREFIX.'%')->orderBy('sort_order')->pluck('id')->all();

        DB::transaction(function () use ($categories, $fallbackCategory, $images, $products): void {
            (new RemoveDemoPostSeeder)->run();

            $index = 0;

            foreach (self::POSTS as $categorySlug => $titles) {
                $category = $categories->get($categorySlug, $fallbackCategory);

                foreach ($titles as [$titleVi, $titleEn]) {
                    $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

                    $post = new Post([
                        'news_category_id' => $category->getKey(),
                        'cover_image_id' => $images === [] ? null : $images[$index % count($images)],
                        'og_image_id' => null,
                        // Rải ngày đăng: bài số 1 mới nhất, mỗi bài cách nhau 3 ngày.
                        'published_at' => now()->startOfHour()->subDays($index * 3),
                    ]);

                    $post->translateOrNew('vi')->fill([
                        'title' => "[MẪU] {$titleVi}",
                        'slug' => self::SLUG_PREFIX."{$number}-".Str::slug($titleVi),
                        'excerpt' => '[MẪU] Tóm tắt demo 1–2 câu — thay bằng nội dung thật.',
                        'content' => $this->content('vi'),
                        'is_published' => true,
                    ]);
                    $post->translateOrNew('en')->fill([
                        'title' => "[SAMPLE] {$titleEn}",
                        'slug' => "sample-demo-news-{$number}-".Str::slug($titleEn),
                        'excerpt' => '[SAMPLE] Demo summary in 1–2 sentences — replace with real content.',
                        'content' => $this->content('en'),
                        'is_published' => true,
                    ]);
                    $post->save();

                    // 2 sản phẩm liên quan, xoay vòng.
                    if (count($products) > 0) {
                        $post->products()->sync(array_unique([
                            $products[($index * 2) % count($products)],
                            $products[($index * 2 + 1) % count($products)],
                        ]));
                    }

                    $index++;
                }
            }
        });

        $this->command?->info('Đã tạo 15 bài viết demo ([MẪU] / [SAMPLE]).');
    }

    private function content(string $locale): string
    {
        return $locale === 'vi'
            ? '<p>[MẪU] Đoạn mở đầu trả lời thẳng câu hỏi chính của bài — thay bằng nội dung thật.</p>'
                .'<h2>[MẪU] Câu hỏi thứ nhất?</h2><p>[MẪU] Đoạn văn giữ chỗ để xem bố cục.</p>'
                .'<h2>[MẪU] Câu hỏi thứ hai?</h2><ul><li>[MẪU] Ý 1</li><li>[MẪU] Ý 2</li><li>[MẪU] Ý 3</li></ul>'
                .'<h3>[MẪU] Bảng ví dụ</h3><table><tbody><tr><th>[MẪU] Cột A</th><th>[MẪU] Cột B</th></tr><tr><td>[MẪU] —</td><td>[MẪU] —</td></tr></tbody></table>'
            : '<p>[SAMPLE] Opening paragraph that answers the main question directly — replace with real content.</p>'
                .'<h2>[SAMPLE] First question?</h2><p>[SAMPLE] Placeholder paragraph to preview the layout.</p>'
                .'<h2>[SAMPLE] Second question?</h2><ul><li>[SAMPLE] Point 1</li><li>[SAMPLE] Point 2</li><li>[SAMPLE] Point 3</li></ul>'
                .'<h3>[SAMPLE] Example table</h3><table><tbody><tr><th>[SAMPLE] Column A</th><th>[SAMPLE] Column B</th></tr><tr><td>[SAMPLE] —</td><td>[SAMPLE] —</td></tr></tbody></table>';
    }
}
