<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module 14: tra bảng redirects theo đường dẫn, có thì chuyển hướng 301/302 và đếm lượt.
 */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = Redirect::normalizeOldUrl('/'.$request->decodedPath());

        if ($this->isExcluded($path)) {
            return $next($request);
        }

        $redirect = Redirect::query()->active()->where('old_url', $path)->first(['id', 'new_url', 'status_code']);

        if (! $redirect) {
            return $next($request);
        }

        // toBase(): đếm lượt không làm đổi updated_at.
        Redirect::query()->whereKey($redirect->id)->toBase()->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);

        return redirect()->to($this->target($redirect->new_url, $request), $redirect->status_code);
    }

    private function isExcluded(string $path): bool
    {
        $admin = '/'.trim((string) config('app.admin_path'), '/');

        foreach ([$admin, '/livewire', '/filament', '/build', '/uploads', '/up'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /** Giữ query string của request (UTM, gclid…) nếu đích chưa có query. */
    private function target(string $newUrl, Request $request): string
    {
        $query = $request->getQueryString();

        if ($query && ! str_contains($newUrl, '?')) {
            $newUrl .= '?'.$query;
        }

        return Redirect::isExternalUrl($newUrl) ? $newUrl : url($newUrl);
    }
}
