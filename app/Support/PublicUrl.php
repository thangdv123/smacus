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
    /**
     * Đường dẫn nếu nội dung đang hiển thị được ở ngôn ngữ đó (bật, chưa xóa, bản dịch đã xuất bản,
     * bài viết đã tới ngày đăng) — cùng quy tắc với menu. Không hiển thị được: null.
     */
    public static function visible(?Model $model, string $locale): ?string
    {
        $type = match (true) {
            $model instanceof Product => 'product',
            $model instanceof ProductCategory => 'product_category',
            $model instanceof Post => 'post',
            $model instanceof NewsCategory => 'news_category',
            $model instanceof Page => 'page',
            default => null,
        };

        return $type ? \App\Models\MenuItem::resolveTarget($model, $locale, $type)['url'] ?? null : null;
    }

    /**
     * Nút chuyển ngôn ngữ: trang tương ứng ở ngôn ngữ kia; chưa có thì lần lượt thử các trang cha,
     * cuối cùng là trang chủ ngôn ngữ kia (CLAUDE.md mục 5).
     *
     * @param  list<Model|string|null>  $candidates  model, hoặc key trang không slug (products_index, news_index…)
     * @return array<string, string> ['vi' => …, 'en' => …]
     */
    public static function alternates(array $candidates): array
    {
        $result = [];

        foreach (['vi', 'en'] as $locale) {
            foreach ($candidates as $candidate) {
                $url = is_string($candidate) ? static::path($candidate, $locale) : static::visible($candidate, $locale);
                if ($url) {
                    $result[$locale] = $url;

                    break;
                }
            }

            $result[$locale] ??= static::path('home', $locale);
        }

        return $result;
    }
}
