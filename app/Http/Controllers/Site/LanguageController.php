<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Khách tự chọn ngôn ngữ: ghi cookie (không tự chuyển ngôn ngữ nữa) rồi về trang tương ứng.
 */
class LanguageController extends Controller
{
    public const COOKIE = 'site_locale';

    public function switch(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);

        $to = (string) $request->query('to', '');

        // Chỉ cho về đường dẫn trong site, đúng ngôn ngữ đã chọn.
        if (! preg_match('~^/'.$locale.'(/[^\s]*)?$~', $to) || str_starts_with($to, '//')) {
            $to = '/'.$locale;
        }

        return redirect($to)->withCookie(cookie()->forever(self::COOKIE, $locale));
    }

    /** Trang "/" (tạm thời): theo lựa chọn đã lưu, mặc định tiếng Việt. Tự nhận diện quốc gia làm ở bước P8. */
    public function root(Request $request): RedirectResponse
    {
        $locale = $request->cookie(self::COOKIE);

        return redirect('/'.(in_array($locale, SetLocale::LOCALES, true) ? $locale : 'vi'), 302);
    }
}
