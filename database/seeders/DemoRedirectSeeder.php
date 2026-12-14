<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Support\PublicUrl;
use Illuminate\Database\Seeder;

/**
 * Redirect mẫu để thử trang Hệ thống → Redirect.
 * Đường dẫn cũ luôn chứa "mau-demo" để nhận biết / xóa: php artisan db:seed --class=RemoveDemoRedirectSeeder
 * Đích trỏ tới sản phẩm / bài viết / danh mục DEMO (chạy DemoCatalogSeeder, DemoPostSeeder trước).
 * Chạy lại nhiều lần không bị nhân đôi.
 *   php artisan db:seed --class=DemoRedirectSeeder
 */
class DemoRedirectSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [];

        // --- Tự động (giả lập đã đổi slug sản phẩm / bài viết / danh mục demo) ---
        $products = Product::query()->where('code', 'like', 'MAU-%')->orderBy('code')->take(4)->get();
        foreach ($products as $i => $product) {
            foreach (['vi', 'en'] as $locale) {
                $new = PublicUrl::path('product', $locale, $product->translate($locale, false)?->slug);
                if ($new && ($locale === 'vi' || $i < 2)) {
                    $prefix = $locale === 'vi' ? '/vi/san-pham/mau-demo-ten-cu-' : '/en/products/mau-demo-old-name-';
                    $rows[] = [$prefix.($i + 1), $new, 301, true, true];
                }
            }
        }

        $posts = Post::query()->whereHas('translations', fn ($q) => $q->where('slug', 'like', 'mau-demo-tin-%'))->orderBy('id')->take(2)->get();
        foreach ($posts as $i => $post) {
            $rows[] = ['/vi/tin-tuc/mau-demo-bai-cu-'.($i + 1), PublicUrl::path('post', 'vi', $post->translate('vi', false)?->slug), 301, true, true];
        }

        $category = ProductCategory::query()->whereHas('translations', fn ($q) => $q->where('slug', 'like', 'mau-demo-%'))->first();
        $categoryUrl = PublicUrl::path('product_category', 'vi', $category?->translate('vi', false)?->slug);
        if ($categoryUrl) {
            $rows[] = ['/vi/danh-muc/mau-demo-danh-muc-cu', $categoryUrl, 301, true, true];
        }

        $newsCategory = NewsCategory::query()->whereHas('translations', fn ($q) => $q->where('locale', 'en'))->first();
        $newsUrl = PublicUrl::path('news_category', 'en', $newsCategory?->translate('en', false)?->slug);

        // --- Tạo tay ---
        $aboutUrl = PublicUrl::path('page', 'vi', Page::system('about')?->translate('vi', false)?->slug);
        $rows[] = ['/mau-demo-gioi-thieu-cong-ty.html', $aboutUrl ?? '/vi', 301, false, true];
        $rows[] = ['/mau-demo-san-pham-cu', $categoryUrl ?? '/vi', 301, false, true];
        $rows[] = ['/mau-demo-khuyen-mai-thang-12', $categoryUrl ?? '/vi', 302, false, true];
        $rows[] = ['/en/mau-demo-old-blog', $newsUrl ?? '/en', 301, false, true];
        $rows[] = ['/mau-demo-catalogue-cu.pdf', 'https://example.com/mau-demo-catalogue', 302, false, true];
        $rows[] = ['/mau-demo-trang-da-go', '/vi', 301, false, false];   // đang tắt

        $created = 0;
        foreach ($rows as $n => [$old, $new, $code, $auto, $active]) {
            if (! $new) {
                continue;
            }

            $redirect = Redirect::query()->firstOrNew(['old_url' => $old]);
            $redirect->fill(['new_url' => $new, 'status_code' => $code, 'is_auto' => $auto, 'is_active' => $active])->save();

            // Lượt truy cập giả để xem cột "Lượt" / "Lần gần nhất" (dữ liệu MẪU).
            $hits = $active ? [37, 12, 5, 0, 64, 3, 21, 9, 0, 15, 2, 48, 7, 1][$n % 14] : 0;
            Redirect::query()->whereKey($redirect->id)->toBase()->update([
                'hits' => $hits,
                'last_hit_at' => $hits ? now()->subHours(($n + 1) * 7) : null,
            ]);
            $created++;
        }

        if ($products->isEmpty() || $posts->isEmpty()) {
            $this->command?->warn('Chưa có sản phẩm / bài viết demo: chạy DemoCatalogSeeder, DemoPostSeeder để có đủ redirect tự động mẫu.');
        }

        $this->command?->info("Đã tạo/cập nhật {$created} redirect mẫu (đường dẫn cũ chứa \"mau-demo\").");
    }
}
