<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache toàn trang public (P8). Middleware toàn cục, chạy sau redirect và trước session / định tuyến:
 * trang đã cache trả ngay (không mở session, không truy vấn database). Quy tắc: App\Support\PageCache.
 */
class CachePublicPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! PageCache::enabled() || ! ($key = PageCache::key($request))) {
            return $next($request);
        }

        if (($html = PageCache::get($key)) !== null) {
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-cache, private',
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $response->headers->has('X-No-Page-Cache')
            && is_string($content = $response->getContent()) && $content !== '') {
            PageCache::put($key, $content);
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }
}
