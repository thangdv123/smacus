<?php

namespace App\Providers;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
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
        // CSS thư viện media cho trang admin (publish bằng: php artisan filament:assets)
        FilamentAsset::register([
            Css::make('media-library', resource_path('css/media-library.css')),
        ]);
    }
}
