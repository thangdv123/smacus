<?php

namespace App\Http\Controllers\Site;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\Concerns\HandlesLeadForms;
use App\Models\Lead;
use App\Support\LeadForms;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Các form lead khác (P6, CLAUDE.md mục 8): đăng ký đại lý, RFQ xuất khẩu, xin mẫu, OEM.
 * Định nghĩa ô ở App\Support\LeadForms. Lưu lead status = new → chuông admin (không gửi email).
 * File đính kèm (RFQ, OEM) lưu ở disk riêng tư 'local', chỉ admin tải được.
 */
class LeadFormController extends Controller
{
    use HandlesLeadForms;

    public function store(Request $request, string $form): JsonResponse|RedirectResponse
    {
        abort_unless(LeadForms::exists($form), 404);
        $locale = app()->getLocale();

        if ($this->looksLikeBot($request)) {
            return $this->success($request, $locale, $form);
        }

        $definition = LeadForms::get($form);

        $data = $this->validateLead($request, LeadForms::rules($form, $locale), [
            'phone.regex' => __('site.quote_form.errors.phone'),
            'attachments.max' => __('site.lead_forms.errors.files_count', ['max' => LeadForms::MAX_FILES]),
            'attachments.*.max' => __('site.lead_forms.errors.file_size', ['max' => LeadForms::MAX_FILE_KB / 1024]),
            'attachments.*.mimes' => __('site.lead_forms.errors.file_type'),
            'attachments.*.uploaded' => __('site.lead_forms.errors.file_size', ['max' => LeadForms::MAX_FILE_KB / 1024]),
        ], LeadForms::attributes($form));

        if ($data instanceof JsonResponse) {
            return $data;
        }

        // Ô "sản phẩm quan tâm": ưu tiên sản phẩm gắn sẵn (mở từ trang sản phẩm), khách gõ thêm thì ghép vào.
        $product = $this->visibleProduct($data['product_id'] ?? null, $locale);
        $interest = collect([$product ? $this->productLabel($product, $locale) : null, $data['product_interest'] ?? null])
            ->map(fn (?string $v): string => trim((string) $v))->filter()->unique()->implode(' | ');

        $columns = collect($definition['fields'])->keys()
            ->reject(fn (string $field): bool => in_array($field, ['attachments', 'product_interest'], true))
            ->mapWithKeys(fn (string $field): array => [$field => $this->clip($data[$field] ?? null, LeadForms::max($field) + 3)]);

        DB::transaction(function () use ($request, $data, $definition, $columns, $locale, $product, $interest): void {
            $lead = Lead::create($columns->all() + [
                'locale' => $locale,
                'type' => $definition['type'],
                'status' => LeadStatus::New,
                // Chủ dự án bỏ checkbox đồng ý (14/12/2026).
                'consent' => false,
                'product_id' => $product?->id,
                'product_interest' => $this->clip($interest, 253),
            ] + $this->attribution($request, $data));

            foreach ((array) $request->file('attachments', []) as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $lead->attachments()->create([
                        'disk' => 'local',
                        'path' => $file->storeAs('lead-attachments/'.now()->format('Y/m'), Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'local'),
                        'original_name' => Str::limit($file->getClientOriginalName(), 250),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }
        });

        return $this->success($request, $locale, $form);
    }

    /** Trang cảm ơn riêng từng form (khi gửi không qua JavaScript). Không index. */
    public function thanks(string $form): View
    {
        abort_unless(LeadForms::exists($form), 404);

        return view('site.lead-thanks', [
            'form' => $form,
            'event' => LeadForms::get($form)['event'],
            'alternates' => [
                'vi' => PublicUrl::path('lead_thanks', 'vi', $form),
                'en' => PublicUrl::path('lead_thanks', 'en', $form),
            ],
        ]);
    }

    private function success(Request $request, string $locale, string $form): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('site.lead_forms.'.$form.'.thanks')]);
        }

        return redirect(PublicUrl::path('lead_thanks', $locale, $form));
    }
}
