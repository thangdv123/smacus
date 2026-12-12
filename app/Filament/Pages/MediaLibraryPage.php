<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Trang quản lý thư viện media (upload, sửa alt, xóa).
 */
class MediaLibraryPage extends Page
{
    protected string $view = 'filament.pages.media-library';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Thư viện media';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Thư viện media';

    protected static ?string $slug = 'thu-vien-media';

    protected Width|string|null $maxContentWidth = Width::Full;
}
