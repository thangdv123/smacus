<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Cài đặt dạng key / value. locale = null là giá trị dùng chung,
 * locale = 'vi' / 'en' là giá trị riêng từng ngôn ngữ.
 *
 * Đọc: Setting::get('hotline'), Setting::get('company_name', 'en')
 * Ghi: Setting::set('hotline', '...'), Setting::set('company_name', '...', 'vi')
 */
class Setting extends Model
{
    public const CACHE_KEY = 'settings.all';

    protected $fillable = ['key', 'locale', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function get(string $key, ?string $locale = null, mixed $default = null): mixed
    {
        return static::allCached()[static::index($key, $locale)] ?? $default;
    }

    public static function set(string $key, mixed $value, ?string $locale = null): void
    {
        $value = is_string($value) ? trim($value) : $value;

        static::query()->updateOrCreate(
            ['key' => $key, 'locale' => $locale],
            ['value' => $value === '' ? null : $value],
        );
    }

    /**
     * @return array<string, string|null>
     */
    protected static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => static::query()
            ->get(['key', 'locale', 'value'])
            ->mapWithKeys(fn (self $setting): array => [
                static::index($setting->key, $setting->locale) => $setting->value,
            ])
            ->all());
    }

    protected static function index(string $key, ?string $locale): string
    {
        return $locale === null ? $key : "{$key}.{$locale}";
    }
}
