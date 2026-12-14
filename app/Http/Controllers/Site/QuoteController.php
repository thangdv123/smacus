<?php

namespace App\Http\Controllers\Site;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\Concerns\HandlesLeadForms;
use App\Models\Lead;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Form yêu cầu báo giá (CLAUDE.md mục 8a): trang chủ, trang Liên hệ, popup mọi trang.
 * Lưu lead type = quote, status = new → Lead tự báo chuông trong admin (không gửi email).
 * Gửi bằng fetch (popup hiện lời cảm ơn) hoặc POST thường (chuyển sang trang cảm ơn).
 */
class QuoteController extends Controller
{
    use HandlesLeadForms;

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

        $data = $this->validateLead($request, [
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

        if ($data instanceof JsonResponse) {
            return $data;
        }

        // Sản phẩm (mở popup từ trang sản phẩm).
        $product = $this->visibleProduct($data['product_id'] ?? null, $locale);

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
            'product_interest' => $product ? $this->productLabel($product, $locale) : null,
        ] + $this->attribution($request, $data));

        return $this->success($request, $locale);
    }

    /** Trang cảm ơn (khi gửi không qua JavaScript). Không index. */
    public function thanks(): View
    {
        return view('site.quote-thanks', [
            'alternates' => PublicUrl::alternates(['quote_thanks']),
        ]);
    }

    private function success(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('site.quote_form.thanks_text')]);
        }

        return redirect(PublicUrl::path('quote_thanks', $locale));
    }
}
