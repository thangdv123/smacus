<?php

namespace App\Enums;

use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Support\Contracts\HasLabel;

enum MenuItemType: string implements HasLabel
{
    case Home = 'home';
    case ProductsIndex = 'products_index';
    case ProductCategory = 'product_category';
    case Product = 'product';
    case NewsIndex = 'news_index';
    case NewsCategory = 'news_category';
    case Post = 'post';
    case Page = 'page';
    case Custom = 'custom';

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Trang chủ',
            self::ProductsIndex => 'Trang tất cả sản phẩm',
            self::ProductCategory => 'Danh mục sản phẩm',
            self::Product => 'Sản phẩm',
            self::NewsIndex => 'Trang tin tức',
            self::NewsCategory => 'Chuyên mục tin',
            self::Post => 'Bài viết',
            self::Page => 'Trang (giới thiệu, liên hệ…)',
            self::Custom => 'Liên kết tự nhập',
        };
    }

    /** Model được trỏ tới (null = không cần chọn mục). */
    public function linkableClass(): ?string
    {
        return match ($this) {
            self::ProductCategory => ProductCategory::class,
            self::Product => Product::class,
            self::NewsCategory => NewsCategory::class,
            self::Post => Post::class,
            self::Page => Page::class,
            default => null,
        };
    }

    public function needsTarget(): bool
    {
        return $this->linkableClass() !== null;
    }

    /** Khóa trong config/public_urls.php. */
    public function urlKey(): ?string
    {
        return match ($this) {
            self::Home => 'home',
            self::ProductsIndex => 'products_index',
            self::NewsIndex => 'news_index',
            self::Custom => null,
            default => $this->value,
        };
    }

    /** Có thể tự liệt kê danh mục con làm menu con. */
    public function canShowChildren(): bool
    {
        return in_array($this, [self::ProductsIndex, self::ProductCategory, self::NewsIndex, self::NewsCategory], true);
    }

    /** Tên mặc định khi để trống ô "Tên hiển thị" (loại không trỏ tới mục cụ thể). */
    public function defaultLabel(string $locale): ?string
    {
        return match ($this) {
            self::Home => $locale === 'vi' ? 'Trang chủ' : 'Home',
            self::ProductsIndex => $locale === 'vi' ? 'Sản phẩm' : 'Products',
            self::NewsIndex => $locale === 'vi' ? 'Tin tức' : 'News',
            default => null,
        };
    }
}
