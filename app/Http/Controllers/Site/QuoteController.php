<?php

namespace App\Http\Controllers\Site;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Product;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Form yêu cầu báo giá (CLAUDE.md mục 8a): trang chủ, trang Liên hệ, popup mọi trang.
 * Lưu lead type = quote, status = new → Lead tự báo chuông trong admin (không gửi email).
 * Gửi bằng fetch (popup hiện lời cảm ơn) hoặc POST thường (chuyển sang trang cảm ơn).
 */
class QuoteController extends Controller
{
    /** Tên ô bẫy (ẩn với người thật, bot hay điền). */
    public const HONEYPOT = 'fax_number';

    /** Gửi nhanh hơn số giây này kể từ lúc tải form = bot. */
    private const MIN_SECONDS = 3;

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $locale = app()->getLocale();

        // Chống spam: ô bẫy có chữ, hoặc gửi quá nhanh → giả vờ thành công, không lưu.
        if ($this->looksLikeBot($request)) {
            return $this->success($request, $locale);
        }

        $phoneRule = $locale === 'vi'
            ? 'regex:/^(?:\+?84|0)\d{9,10}$/'   // số Việt Nam: 0xxxxxxxxx hoặc +84…
            : 'regex:/^\+?\d{7,15}$/';          // số quốc tế

        $request->merge(['phone' => preg_replace('/[\s.\-()]/', '', (string) $request->input('phone'))]);

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'phone' => ['required', 'string', 'max:20', $phoneRule],
                'email' => ['nullable', 'email:rfc', 'max:190'],
                'message' => ['nullable', 'string', 'max:3000'],
                'product_id' => ['nullable', 'integer'],
                'source_url' => ['nullable', 'string', 'max:2048'],
                'referrer' => ['nullable', 'string', 'max:2048'],
                'utm_source' => ['nullable', 'string', 'max:190'],
                'utm_medium' => ['nullable', 'string', 'max:190'],
                'utm_campaign' => ['nullable', 'string', 'max:190'],
                'gclid' => ['nullable', 'string', 'max:190'],
            ], [
                'phone.regex' => __('site.quote_form.errors.phone'),
            ], [
                'name' => __('site.quote_form.name'),
                'phone' => __('site.quote_form.phone'),
                'email' => __('site.quote_form.email'),
                'message' => __('site.quote_form.message'),
            ]);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'errors' => $e->errors()], 422);
            }

            throw $e;
        }

        // Sản phẩm (mở popup từ trang sản phẩm): chỉ nhận sản phẩm đang hiển thị ở ngôn ngữ này.
        $product = ! empty($data['product_id']) ? Product::query()->with('translations')->find($data['product_id']) : null;
        if ($product && ! PublicUrl::visible($product, $locale)) {
            $product = null;
        }

        Lead::create([
            'locale' => $locale,
            'type' => LeadType::Quote,
            'status' => LeadStatus::New,
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'message' => $data['message'] ?? null,
            // Chủ dự án bỏ checkbox đồng ý (14/12/2026) → không có đồng ý rõ ràng.
            'consent' => false,
            'product_id' => $product?->id,
            'product_interest' => $product ? Str::limit($product->code.' — '.$product->translate($locale)->name, 250) : null,
            'source_url' => $this->clip($data['source_url'] ?? $request->headers->get('referer'), 2048),
            'referrer' => $this->clip($data['referrer'] ?? null, 2048),
            'utm_source' => $this->clip($data['utm_source'] ?? $request->query('utm_source'), 190),
            'utm_medium' => $this->clip($data['utm_medium'] ?? $request->query('utm_medium'), 190),
            'utm_campaign' => $this->clip($data['utm_campaign'] ?? $request->query('utm_campaign'), 190),
            'gclid' => $this->clip($data['gclid'] ?? $request->query('gclid'), 190),
            'ip' => $request->ip(),
            'user_agent' => $this->clip($request->userAgent(), 1024),
        ]);

        return $this->success($request, $locale);
    }

    /** Trang cảm ơn (khi gửi không qua JavaScript). Không index. */
    public function thanks(): View
    {
        return view('site.quote-thanks', [
            'alternates' => PublicUrl::alternates(['quote_thanks']),
        ]);
    }

    /** Mã thời gian mã hóa, đặt vào form lúc hiển thị (kiểm tra gửi quá nhanh). */
    public static function timestamp(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    private function looksLikeBot(Request $request): bool
    {
        if (filled($request->input(self::HONEYPOT))) {
            return true;
        }

        try {
            $sentAt = (int) Crypt::decryptString((string) $request->input('ts'));
        } catch (\Throwable) {
            return true; // thiếu / sửa mã thời gian
        }

        return now()->timestamp - $sentAt < self::MIN_SECONDS;
    }

    private function success(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('site.quote_form.thanks_text')]);
        }

        return redirect(PublicUrl::path('quote_thanks', $locale));
    }

    private function clip(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $max - 3);
    }
}
