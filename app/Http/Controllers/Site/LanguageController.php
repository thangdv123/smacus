<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Ngôn ngữ (CLAUDE.md mục 5):
 * - Khách tự chọn: ghi cookie (không tự chuyển nữa) rồi về trang tương ứng.
 * - Trang "/" lần đầu: cookie → quốc gia (Cloudflare CF-IPCountry: VN → /vi, khác → /en) → Accept-Language → /en.
 *   Bot không bị chuyển hướng theo vị trí: thấy trang chọn ngôn ngữ. Link sâu (/vi/…, /en/…) không bao giờ tự chuyển.
 */
class LanguageController extends Controller
{
    public const COOKIE = 'site_locale';

    /** Nhận diện bot (công cụ tìm kiếm, AI, mạng xã hội, công cụ kiểm tra) theo User-Agent. */
    private const BOT_PATTERN = '~bot|crawl|spider|slurp|mediapartners|facebookexternalhit|facebookcatalog|embedly|quora link preview|whatsapp/|telegrambot|zalobot|skypeuripreview|lighthouse|pagespeed|headless|python-requests|curl|wget|chatgpt|gptbot|claude|perplexity|bytespider|petalbot|ia_archiver~i';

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

    /** Trang "/": không cache (mỗi khách một kết quả). */
    public function root(Request $request): RedirectResponse|Response
    {
        $saved = $request->cookie(self::COOKIE);

        if (! in_array($saved, SetLocale::LOCALES, true) && self::isBot($request)) {
            return response()->view('site.language-select', [], 200)->header('Cache-Control', 'no-cache, private');
        }

        $locale = in_array($saved, SetLocale::LOCALES, true) ? $saved : self::detect($request);

        return redirect('/'.$locale, 302)->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Vary' => 'Cookie, CF-IPCountry, Accept-Language, User-Agent',
        ]);
    }

    public static function isBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1;
    }

    /** Ngôn ngữ đoán cho khách chưa chọn: quốc gia (Cloudflare) → ngôn ngữ trình duyệt → tiếng Anh (x-default). */
    public static function detect(Request $request): string
    {
        $country = strtoupper((string) (app()->environment('production') ? null : config('site.geo_fake_country')) ?: (string) $request->header('CF-IPCountry'));

        // XX = không xác định, T1 = mạng Tor (Cloudflare).
        if (preg_match('/^[A-Z]{2}$/', $country) && ! in_array($country, ['XX', 'T1'], true)) {
            return $country === 'VN' ? 'vi' : 'en';
        }

        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr($language, 0, 2));
            if (in_array($code, SetLocale::LOCALES, true)) {
                return $code;
            }
        }

        return 'en';
    }
}
