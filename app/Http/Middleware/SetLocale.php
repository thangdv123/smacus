<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nhóm route {locale}: đặt ngôn ngữ theo /vi hoặc /en.
 */
class SetLocale
{
    public const LOCALES = ['vi', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless(in_array($locale, self::LOCALES, true), 404);

        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);
        // Controller không cần nhận tham số locale.
        $request->route()->forgetParameter('locale');

        return $next($request);
    }
}
