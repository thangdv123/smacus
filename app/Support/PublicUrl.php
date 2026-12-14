<?php

namespace App\Support;

/**
 * Đường dẫn public theo mẫu trong config/public_urls.php.
 */
class PublicUrl
{
    public static function path(string $type, string $locale, ?string $slug): ?string
    {
        $pattern = config("public_urls.{$type}.{$locale}");

        if (! $pattern || blank($slug)) {
            return null;
        }

        return str_replace('{slug}', $slug, $pattern);
    }
}
