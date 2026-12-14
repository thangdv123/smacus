<?php

namespace App\Models\Concerns;

use App\Models\Redirect;
use App\Support\PublicUrl;

/**
 * Dùng trên model bản dịch có cột slug + locale + is_published.
 * Đổi slug của bản đã xuất bản → tự tạo redirect 301 từ URL cũ sang URL mới.
 * Model phải khai báo: protected static string $publicUrlType = 'product'; (khóa trong config/public_urls.php)
 */
trait RedirectsOnSlugChange
{
    protected static function bootRedirectsOnSlugChange(): void
    {
        static::updated(function ($translation) {
            if (! $translation->wasChanged('slug') || ! $translation->getOriginal('is_published')) {
                return;
            }

            $type = static::$publicUrlType;
            $locale = $translation->locale;

            Redirect::fromSlugChange(
                PublicUrl::path($type, $locale, $translation->getOriginal('slug')),
                PublicUrl::path($type, $locale, $translation->slug),
            );
        });
    }
}
