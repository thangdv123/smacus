<?php

namespace App\Providers;

use App\Models\Attribute;
use App\Models\Document;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Policies\AdminOnlyPolicy;
use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\View\Composers\SiteComposer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // P8: sửa nội dung (mọi model App\Models\*, trừ lead / user / redirect) → xóa cache toàn trang public.
        \Illuminate\Support\Facades\Event::listen(
            ['eloquent.saved: *', 'eloquent.deleted: *', 'eloquent.restored: *'],
            fn (string $event, array $data) => $data[0] instanceof \Illuminate\Database\Eloquent\Model ? \App\Support\PageCache::modelChanged($data[0]) : null,
        );
        // `php artisan optimize` / `optimize:clear` (khi deploy) cũng xóa cache trang.
        $this->optimizes(optimize: 'page-cache:clear', clear: 'page-cache:clear', key: 'page-cache');

        // Form yêu cầu báo giá: tối đa 3 lần / phút và 20 lần / ngày cho mỗi IP.
        \Illuminate\Support\Facades\RateLimiter::for('quote', fn (\Illuminate\Http\Request $request) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by('quote-m:'.$request->ip())
                ->response(fn () => $this->tooManyQuotes($request)),
            \Illuminate\Cache\RateLimiting\Limit::perDay(20)->by('quote-d:'.$request->ip())
                ->response(fn () => $this->tooManyQuotes($request)),
        ]);

        // Module 13: sản phẩm / nội dung chỉ admin. (Lead, User: LeadPolicy, UserPolicy tự nhận theo tên.)
        foreach ([Product::class, ProductCategory::class, Attribute::class, NewsCategory::class, Post::class, Page::class, Faq::class, Document::class, Media::class, MediaFolder::class, Redirect::class, Menu::class, MenuItem::class, HomeBlock::class] as $model) {
            Gate::policy($model, AdminOnlyPolicy::class);
        }

        // Tên ngắn lưu trong cột *_type của quan hệ đa hình (FAQ gắn vào trang / sản phẩm / danh mục).
        Relation::morphMap([
            'page' => Page::class,
            'product' => Product::class,
            'product_category' => ProductCategory::class,
            // Menu (Module menu) trỏ tới bài viết / chuyên mục tin.
            'post' => Post::class,
            'news_category' => NewsCategory::class,
        ]);

        // Giao diện public: thông tin liên hệ + menu cho layout.
        View::composer(['components.layouts.site', 'site.*'], \App\View\Composers\SiteComposer::class);

        // CSS thư viện media cho trang admin (publish bằng: php artisan filament:assets)
        FilamentAsset::register([
            Css::make('media-library', resource_path('css/media-library.css')),
        ]);
    }

    /** Gửi form quá nhiều lần: báo lỗi dễ hiểu (JSON cho popup, quay lại form cho POST thường). */
    private function tooManyQuotes(\Illuminate\Http\Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $message = __('site.quote_form.errors.too_many');

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'errors' => ['form' => [$message]]], 429)
            : redirect(\App\Support\PageCache::errorUrl(url()->previous()))->withInput()->withErrors(['form' => $message]);
    }
}
