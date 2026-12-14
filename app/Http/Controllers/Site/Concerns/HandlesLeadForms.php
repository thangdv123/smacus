<?php

namespace App\Http\Controllers\Site\Concerns;

use App\Models\Product;
use App\Support\PageCache;
use App\Support\PublicUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Phần dùng chung của các form lead public (báo giá, đại lý, RFQ, xin mẫu, OEM):
 * chống spam (ô bẫy + mã thời gian), kiểm tra dữ liệu (lỗi JSON cho fetch), nguồn khách (UTM…), sản phẩm.
 */
trait HandlesLeadForms
{
    /** Tên ô bẫy (ẩn với người thật, bot hay điền). */
    public const HONEYPOT = 'fax_number';

    /** Gửi nhanh hơn số giây này kể từ lúc tải form = bot. */
    private const MIN_SECONDS = 3;

    /** Mã thời gian mã hóa, đặt vào form lúc hiển thị (kiểm tra gửi quá nhanh). */
    public static function timestamp(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    protected function looksLikeBot(Request $request): bool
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

    /**
     * Kiểm tra dữ liệu; gửi bằng fetch thì trả lỗi JSON 422 (hiện dưới từng ô).
     * Số điện thoại được bỏ khoảng trắng, chấm, gạch, ngoặc trước khi kiểm tra.
     */
    protected function validateLead(Request $request, array $rules, array $messages, array $attributes): array|JsonResponse
    {
        if ($request->has('phone')) {
            $request->merge(['phone' => preg_replace('/[\s.\-()]/', '', (string) $request->input('phone'))]);
        }

        try {
            return $request->validate($rules, $messages, $attributes);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'errors' => $e->errors()], 422);
            }

            // Quay lại trang form kèm ?form_error=1 → không lấy bản cache (cần hiện lỗi + dữ liệu đã nhập).
            throw $e->redirectTo(PageCache::errorUrl(url()->previous()));
        }
    }

    /** Sản phẩm gắn kèm: chỉ nhận sản phẩm đang hiển thị ở ngôn ngữ này. */
    protected function visibleProduct(mixed $id, string $locale): ?Product
    {
        $product = filled($id) ? Product::query()->with('translations')->find((int) $id) : null;

        return $product && PublicUrl::visible($product, $locale) ? $product : null;
    }

    protected function productLabel(Product $product, string $locale): string
    {
        return Str::limit($product->code.' — '.$product->translate($locale)->name, 250);
    }

    /** Nguồn khách + thông tin kỹ thuật ghi kèm lead. */
    protected function attribution(Request $request, array $data): array
    {
        return [
            'source_url' => $this->clip($data['source_url'] ?? $request->headers->get('referer'), 2048),
            'referrer' => $this->clip($data['referrer'] ?? null, 2048),
            'utm_source' => $this->clip($data['utm_source'] ?? $request->query('utm_source'), 190),
            'utm_medium' => $this->clip($data['utm_medium'] ?? $request->query('utm_medium'), 190),
            'utm_campaign' => $this->clip($data['utm_campaign'] ?? $request->query('utm_campaign'), 190),
            'gclid' => $this->clip($data['gclid'] ?? $request->query('gclid'), 190),
            'ip' => $request->ip(),
            'user_agent' => $this->clip($request->userAgent(), 1024),
        ];
    }

    protected function clip(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $max - 3);
    }
}
