<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tên ngắn lưu trong cột *_type của quan hệ đa hình (FAQ gắn vào trang / sản phẩm / danh mục).
        Relation::morphMap([
            'page' => Page::class,
            'product' => Product::class,
            'product_category' => ProductCategory::class,
        ]);

        // CSS thư viện media cho trang admin (publish bằng: php artisan filament:assets)
        FilamentAsset::register([
            Css::make('media-library', resource_path('css/media-library.css')),
        ]);
    }
}
