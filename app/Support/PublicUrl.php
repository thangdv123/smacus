<?php

namespace App\Support;

use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Model;

/**
 * Đường dẫn public theo mẫu trong config/public_urls.php.
 */
class PublicUrl
{
    public static function path(string $type, string $locale, ?string $slug = null): ?string
    {
        $pattern = config("public_urls.{$type}.{$locale}");

        if (! $pattern) {
            return null;
        }

        if (! str_contains($pattern, '{slug}')) {
            return $pattern;
        }

        if (blank($slug)) {
            return null;
        }

        return str_replace('{slug}', $slug, $pattern);
    }

    /** Đường dẫn của một sản phẩm / danh mục / bài viết / trang theo slug của ngôn ngữ đó. */
    public static function forModel(Model $model, string $locale): ?string
    {
        $type = match (true) {
            $model instanceof Product => 'product',
            $model instanceof ProductCategory => 'product_category',
            $model instanceof Post => 'post',
            $model instanceof NewsCategory => 'news_category',
            $model instanceof Page => 'page',
            default => null,
        };

        return $type ? static::path($type, $locale, $model->translate($locale, false)?->slug) : null;
    }
}
