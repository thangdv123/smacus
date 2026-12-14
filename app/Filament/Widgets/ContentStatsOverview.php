<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Document;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Số liệu nội dung (không phụ thuộc khoảng thời gian). Chỉ admin thấy.
 */
class ContentStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Nội dung website';

    protected ?string $description = 'Tổng hiện tại, không theo khoảng thời gian.';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected function getStats(): array
    {
        $products = Product::query()->count();
        $activeProducts = Product::query()->where('is_active', true)->count();
        $missingEn = Product::query()->where('is_active', true)->whereDoesntHave('translations', self::published('en'))->count();

        $posts = Post::query()->count();
        $postsVi = Post::query()->whereHas('translations', self::published('vi'))->count();
        $postsEn = Post::query()->whereHas('translations', self::published('en'))->count();

        $documents = Document::query()->where('is_active', true)->count();
        $downloads = (int) Document::query()->sum('download_count');

        $redirects = Redirect::query()->active()->count();
        $hits = (int) Redirect::query()->sum('hits');

        return [
            Stat::make('Sản phẩm đang bật', $activeProducts.' / '.$products)
                ->description($missingEn ? "{$missingEn} sản phẩm chưa xuất bản bản English" : 'Đủ bản English')
                ->descriptionIcon($missingEn ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($missingEn ? 'warning' : 'success')
                ->url(ProductResource::getUrl('index')),
            Stat::make('Bài viết', $posts)
                ->description("Đã xuất bản: {$postsVi} VI · {$postsEn} EN")
                ->descriptionIcon(Heroicon::OutlinedNewspaper)
                ->url(PostResource::getUrl('index')),
            Stat::make('Tài liệu đang bật', $documents)
                ->description("Tổng lượt tải: {$downloads}")
                ->descriptionIcon(Heroicon::OutlinedArrowDownTray)
                ->url(DocumentResource::getUrl('index')),
            Stat::make('Redirect đang bật', $redirects)
                ->description("Tổng lượt chuyển hướng: {$hits}")
                ->descriptionIcon(Heroicon::OutlinedArrowUturnRight)
                ->url(RedirectResource::getUrl('index')),
        ];
    }

    private static function published(string $locale): \Closure
    {
        return fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true);
    }
}
