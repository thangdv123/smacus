<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Redirect extends Model
{
    public const STATUS_CODES = [
        301 => '301 — Vĩnh viễn',
        302 => '302 — Tạm thời',
    ];

    /** Số bước tối đa khi dò chuỗi redirect. */
    private const MAX_HOPS = 10;

    /** Redirect tự tạo trong request hiện tại (để trang admin báo cho người sửa). */
    public static array $autoCreated = [];

    protected $fillable = [
        'old_url',
        'new_url',
        'status_code',
        'is_auto',
        'is_active',
        'created_by',
    ];

    protected $attributes = [
        'status_code' => 301,
        'is_auto' => false,
        'is_active' => true,
        'hits' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'is_auto' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect) {
            $redirect->old_url = static::normalizeOldUrl($redirect->old_url);
            $redirect->new_url = static::normalizeNewUrl($redirect->new_url);

            // Chống chuỗi: A → B mà B đang chuyển tiếp tới C thì lưu thẳng A → C.
            if ($redirect->is_active) {
                $final = static::finalTarget($redirect->new_url, $redirect->old_url, $redirect->getKey());
                if ($final !== null && $final !== $redirect->old_url) {
                    $redirect->new_url = $final;
                }
            }

            $redirect->created_by ??= auth()->id();
        });

        static::saved(function (Redirect $redirect) {
            if (! $redirect->is_active) {
                return;
            }

            // Chống chuỗi: X → A (cũ) thì đổi thành X → C.
            static::query()
                ->whereKeyNot($redirect->getKey())
                ->where('new_url', $redirect->old_url)
                ->update(['new_url' => $redirect->new_url, 'updated_at' => now()]);

            // Bỏ các dòng tự trỏ về chính nó sau khi đổi.
            static::query()->whereColumn('old_url', 'new_url')->delete();
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isExternal(): bool
    {
        return static::isExternalUrl($this->new_url);
    }

    /**
     * Gọi khi slug của nội dung đã xuất bản bị đổi: tạo/cập nhật redirect 301 old → new.
     */
    public static function fromSlugChange(?string $oldPath, ?string $newPath): ?self
    {
        $oldPath = static::normalizeOldUrl($oldPath);
        $newPath = static::normalizeOldUrl($newPath);

        if ($oldPath === null || $newPath === null || $oldPath === $newPath) {
            return null;
        }

        // Đường dẫn mới đang có nội dung thật → bỏ redirect nào đang chiếm nó (vd. đổi slug quay lại tên cũ).
        static::query()->where('old_url', $newPath)->delete();

        $redirect = static::query()->firstOrNew(['old_url' => $oldPath]);
        $redirect->fill([
            'new_url' => $newPath,
            'status_code' => 301,
            'is_active' => true,
            'is_auto' => $redirect->exists ? $redirect->is_auto : true,
        ]);
        $redirect->save();

        static::$autoCreated[] = $redirect;

        return $redirect;
    }

    /**
     * Đích cuối cùng nếu $target đang bị chuyển tiếp tiếp; null nếu không phải chuỗi.
     * Trả về $from khi phát hiện vòng lặp (để validate báo lỗi).
     */
    public static function finalTarget(?string $target, ?string $from = null, ?int $ignoreId = null): ?string
    {
        if ($target === null || static::isExternalUrl($target)) {
            return null;
        }

        $current = $target;
        $seen = [$from];

        for ($i = 0; $i < self::MAX_HOPS; $i++) {
            $next = static::query()
                ->active()
                ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->where('old_url', static::normalizeOldUrl($current))
                ->value('new_url');

            if ($next === null) {
                break;
            }

            if (in_array(static::normalizeOldUrl($next), $seen, true)) {
                return $from;
            }

            $seen[] = static::normalizeOldUrl($current);
            $current = $next;
        }

        return $current === $target ? null : $current;
    }

    public static function isExternalUrl(?string $url): bool
    {
        return (bool) preg_match('~^https?://~i', (string) $url);
    }

    /**
     * Đường dẫn cũ: "/abc/def" — bỏ domain, query, #, dấu "/" cuối.
     */
    public static function normalizeOldUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (static::isExternalUrl($url)) {
            $url = parse_url($url, PHP_URL_PATH) ?? '/';
        }

        $url = preg_split('~[?#]~', $url, 2)[0];
        $url = rawurldecode($url);

        return '/'.trim($url, '/ ');
    }

    /**
     * Đích: URL ngoài giữ nguyên; đường dẫn trong site chuẩn hóa như trên nhưng giữ query.
     */
    public static function normalizeNewUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || static::isExternalUrl($url)) {
            return $url === '' ? null : $url;
        }

        $url = preg_split('~#~', $url, 2)[0];
        [$path, $query] = array_pad(explode('?', $url, 2), 2, null);

        return static::normalizeOldUrl($path).($query !== null && $query !== '' ? '?'.$query : '');
    }
}
