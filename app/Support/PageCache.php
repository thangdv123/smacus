<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Cache toàn trang public (P8, CLAUDE.md mục 9): HTML của trang /vi…, /en… lưu vào cache store 'pages' (file).
 *
 * - Chỉ GET/HEAD, trả 200 text/html. Query chỉ giữ page, sort; bỏ qua utm/gclid…; có query khác → không cache.
 * - Không cache: trang "/" (tự chuyển ngôn ngữ), trang cảm ơn, admin, sitemap…
 * - Sửa bất kỳ nội dung nào trong admin (model App\Models\*) → xóa toàn bộ cache.
 * - Bài hẹn giờ đăng: thời gian cache không vượt quá lúc bài kế tiếp được đăng.
 * - Đổi bản build (npm run build) → khóa cache đổi theo, không dùng HTML trỏ tới CSS/JS cũ.
 * Form trong trang lấy mã CSRF mới trước khi gửi (route csrf.token), nên trang có form vẫn cache được.
 */
class PageCache
{
    /** Query làm thay đổi nội dung trang. */
    private const VARY_QUERY = ['page', 'sort'];

    /** Query không ảnh hưởng nội dung (JS tự đọc nguồn quảng cáo từ URL). */
    private const IGNORED_QUERY = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'zarsrc', 'msclkid'];

    /** Model không hiển thị trên trang public, hoặc chỉ đổi bộ đếm → không xóa cache. */
    private const IGNORED_MODELS = [\App\Models\Lead::class, \App\Models\LeadAttachment::class, \App\Models\User::class, \App\Models\Redirect::class];

    private const COUNTER_COLUMNS = ['hits', 'last_hit_at', 'download_count', 'updated_at'];

    public static function enabled(): bool
    {
        return (bool) config('site.page_cache.enabled');
    }

    public static function store(): Repository
    {
        return Cache::store('pages');
    }

    /** Khóa cache của request; null = không cache request này. */
    public static function key(Request $request): ?string
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return null;
        }

        $path = '/'.trim($request->path(), '/');
        if (! preg_match('#^/(vi|en)(/|$)#', $path) || self::isExcluded($path)) {
            return null;
        }

        $query = [];
        foreach ($request->query() as $name => $value) {
            if (in_array($name, self::VARY_QUERY, true) && is_string($value)) {
                $query[$name] = $value;
            } elseif (! in_array($name, self::IGNORED_QUERY, true)) {
                return null; // query lạ (vd. form_error) → luôn tạo trang mới
            }
        }
        ksort($query);

        return 'page:'.sha1(self::buildVersion().'|'.$path.'?'.http_build_query($query));
    }

    public static function get(string $key): ?string
    {
        return self::store()->get($key);
    }

    public static function put(string $key, string $html): void
    {
        self::store()->put($key, $html, self::ttl());
    }

    /** Xóa toàn bộ cache trang. */
    public static function flush(): void
    {
        self::store()->flush();
    }

    /** Gọi từ sự kiện lưu / xóa model: nội dung public đổi → xóa cache (ngay và cả khi request kết thúc). */
    public static function modelChanged(Model $model): void
    {
        if (! str_starts_with($model::class, 'App\\Models\\') || in_array($model::class, self::IGNORED_MODELS, true)) {
            return;
        }

        // Chỉ tăng bộ đếm (lượt tải tài liệu…) thì nội dung không đổi.
        $changed = array_keys($model->getChanges());
        if ($model->exists && ! $model->wasRecentlyCreated && $changed && ! array_diff($changed, self::COUNTER_COLUMNS)) {
            return;
        }

        self::flush();

        // Xóa lần nữa khi request kết thúc (sau khi transaction đã ghi xong), tránh trang dựng giữa chừng bị lưu.
        static $deferred = false;
        if (! $deferred) {
            $deferred = true;
            app()->terminating(function () use (&$deferred): void {
                $deferred = false;
                self::flush();
            });
        }
    }

    /** Thời gian cache (giây): mặc định theo cấu hình, ngắn lại nếu sắp có bài hẹn giờ đăng. */
    public static function ttl(): int
    {
        $ttl = max(60, (int) config('site.page_cache.ttl'));
        $next = Post::query()->whereNotNull('published_at')->where('published_at', '>', now())->min('published_at');

        return $next ? max(60, min($ttl, (int) now()->diffInSeconds($next, true) + 1)) : $ttl;
    }

    /** URL quay lại form khi gửi lỗi (không JavaScript): thêm ?form_error=1 để bỏ qua cache. */
    public static function errorUrl(string $previous): string
    {
        // Chỉ quay về trang trong website (referer có thể là site khác).
        if (parse_url($previous, PHP_URL_HOST) !== request()->getHost()) {
            $previous = url('/'.app()->getLocale());
        }
        $url = preg_replace('/([?&])form_error=1(&|$)/', '$1', $previous);
        $url = rtrim((string) $url, '?&');
        [$base, $fragment] = array_pad(explode('#', $url, 2), 2, null);

        return $base.(str_contains($base, '?') ? '&' : '?').'form_error=1'.($fragment ? '#'.$fragment : '');
    }

    /** Trang cảm ơn (không index, có sự kiện GA4) → không cache. */
    private static function isExcluded(string $path): bool
    {
        foreach (['vi', 'en'] as $locale) {
            $prefixes = [config("public_urls.quote_thanks.{$locale}"), str_replace('{slug}', '', (string) config("public_urls.lead_thanks.{$locale}"))];
            foreach (array_filter($prefixes) as $prefix) {
                if ($path === rtrim($prefix, '/') || str_starts_with($path, rtrim($prefix, '/').'/')) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Đổi bản build CSS/JS → khóa cache đổi theo. */
    private static function buildVersion(): string
    {
        static $version;

        return $version ??= (string) @filemtime(public_path('build/manifest.json'));
    }
}
