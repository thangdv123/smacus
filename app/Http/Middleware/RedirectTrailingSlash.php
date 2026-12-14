<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * URL có "/" cuối → 301 sang bản không có "/" (mục 5 CLAUDE.md).
 */
class RedirectTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if (($request->isMethod('GET') || $request->isMethod('HEAD')) && $path !== '/' && str_ends_with($path, '/')) {
            $query = $request->getQueryString();

            return redirect()->to(rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl().rtrim($path, '/'), '/').($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }
}
