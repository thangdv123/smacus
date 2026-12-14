<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Dữ liệu thẻ sản phẩm / bài viết dùng chung cho trang chủ và các trang con.
 */
class SiteCards
{
    /** Quan hệ cần nạp sẵn cho thẻ sản phẩm (tránh N+1). */
    public const PRODUCT_WITH = ['translations', 'coverImage.media', 'coverImage.translations', 'attributeValues.attribute.translations', 'attributeValues.translations'];

    public const POST_WITH = ['translations', 'coverImage.translations', 'category.translations'];

    /** Sản phẩm đang bật + đã xuất bản ở ngôn ngữ này. */
    public static function products(string $locale): Builder
    {
        return Product::query()
            ->where('is_active', true)
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true));
    }

    /** Bài đã xuất bản ở ngôn ngữ này, ngày đăng không ở tương lai. */
    public static function posts(string $locale): Builder
    {
        return Post::query()
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true))
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public static function product(Product $product, string $locale): array
    {
        $t = $product->translate($locale);

        return [
            'id' => $product->id,
            'name' => $t->name,
            'code' => $product->code,
            'url' => PublicUrl::forModel($product, $locale),
            'image' => $product->coverImage?->media?->url('medium'),
            'alt' => $product->coverImage?->altFor($locale) ?: $t->name,
            // 2 thuộc tính đầu (vd. Kích thước / Độ dày).
            'specs' => $product->attributeValues->take(2)->map(fn ($v) => [
                'name' => $v->attribute?->translate($locale, false)?->name ?? $v->attribute?->translate('vi', false)?->name,
                'value' => $v->valueFor($locale),
            ])->filter(fn ($s) => filled($s['name']) && filled($s['value']))->values()->all(),
        ];
    }

    public static function post(Post $post, string $locale): array
    {
        $t = $post->translate($locale);
        $category = $post->category?->translate($locale, false);

        return [
            'id' => $post->id,
            'title' => $t->title,
            'excerpt' => $t->excerpt ?: Str::limit(trim(html_entity_decode(strip_tags((string) $t->content))), 220),
            'date' => $post->published_at,
            'url' => PublicUrl::forModel($post, $locale),
            'image' => $post->coverImage?->isImage() ? $post->coverImage->url('medium') : null,
            'image_large' => $post->coverImage?->isImage() ? $post->coverImage->url('large') : null,
            'alt' => $post->coverImage?->translate($locale, false)?->alt ?: $t->title,
            'category' => $category?->is_published ? ['name' => $category->name, 'url' => PublicUrl::forModel($post->category, $locale)] : null,
        ];
    }
}
