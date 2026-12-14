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
}
