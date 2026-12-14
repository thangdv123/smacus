<?php

namespace App\Support;

use App\Enums\LeadType;

/**
 * Định nghĩa các form lead ngoài form báo giá (CLAUDE.md mục 8, P6):
 * đăng ký đại lý, RFQ xuất khẩu, xin mẫu, OEM.
 *
 * Mỗi form: loại lead, đường dẫn (slug trong URL gửi / cảm ơn), sự kiện GA4, danh sách ô.
 * Mỗi ô: tên cột trong bảng leads (trừ 'attachments'), bắt buộc hay không, kiểu nhập.
 * Nhãn ô lấy từ lang/{vi,en}/site.php → lead_forms.fields.<ô> (form có thể đặt nhãn riêng: lead_forms.<form>.labels.<ô>).
 */
class LeadForms
{
    /** Incoterms phổ biến cho ô "Điều kiện giao hàng" (chuẩn ICC, không phải số liệu tự bịa). */
    public const INCOTERMS = ['EXW', 'FOB', 'CFR', 'CIF', 'DAP', 'DDP'];

    /** File đính kèm: tối đa 3 file, mỗi file ≤ 10 MB. */
    public const MAX_FILES = 3;

    public const MAX_FILE_KB = 10240;

    public const FILE_MIMES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'xls', 'xlsx', 'doc', 'docx'];

    /**
     * Tên form (dùng trong URL) => cấu hình.
     *
     * @var array<string, array{type: LeadType, event: string, page: ?string, fields: array<string, array{required?: bool, input?: string}>}>
     */
    public const FORMS = [
        'dealer' => [
            'type' => LeadType::Dealer,
            'event' => 'submit_dealer',
            'page' => 'dealer',
            'fields' => [
                'name' => ['required' => true],
                'phone' => ['required' => true, 'input' => 'tel'],
                'email' => ['input' => 'email'],
                'company' => [],
                'province_state' => ['required' => true],
                'message' => ['input' => 'textarea'],
            ],
        ],
        'export-rfq' => [
            'type' => LeadType::ExportRfq,
            'event' => 'submit_rfq',
            'page' => 'export',
            'fields' => [
                'name' => ['required' => true],
                'email' => ['required' => true, 'input' => 'email'],
                'company' => ['required' => true],
                'country' => ['required' => true],
                'phone' => ['input' => 'tel'],
                'company_website' => ['input' => 'url'],
                'product_interest' => [],
                'quantity' => [],
                'destination_port' => [],
                'incoterm' => ['input' => 'incoterm'],
                'message' => ['input' => 'textarea'],
                'attachments' => ['input' => 'files'],
            ],
        ],
        'sample' => [
            'type' => LeadType::Sample,
            'event' => 'submit_sample',
            'page' => null, // popup trên trang sản phẩm tiếng Anh
            'fields' => [
                'name' => ['required' => true],
                'email' => ['required' => true, 'input' => 'email'],
                'company' => ['required' => true],
                'country' => ['required' => true],
                'phone' => ['input' => 'tel'],
                'product_interest' => [],
                'message' => ['required' => true, 'input' => 'textarea'],
            ],
        ],
        'oem' => [
            'type' => LeadType::Oem,
            'event' => 'submit_oem',
            'page' => 'oem',
            'fields' => [
                'name' => ['required' => true],
                'email' => ['required' => true, 'input' => 'email'],
                'company' => ['required' => true],
                'country' => ['required' => true],
                'phone' => ['input' => 'tel'],
                'company_website' => ['input' => 'url'],
                'product_interest' => [],
                'quantity' => [],
                'message' => ['required' => true, 'input' => 'textarea'],
                'attachments' => ['input' => 'files'],
            ],
        ],
    ];

    /** Độ dài tối đa theo cột bảng leads. */
    private const MAX = [
        'name' => 150, 'phone' => 20, 'email' => 190, 'company' => 190, 'company_website' => 255,
        'country' => 100, 'province_state' => 100, 'product_interest' => 250, 'quantity' => 100,
        'destination_port' => 150, 'message' => 3000,
    ];

    public static function exists(string $form): bool
    {
        return isset(self::FORMS[$form]);
    }

    /** @return array{type: LeadType, event: string, page: ?string, fields: array<string, array{required?: bool, input?: string}>} */
    public static function get(string $form): array
    {
        return self::FORMS[$form];
    }

    /** Form đặt trong trang hệ thống (theo key của trang), vd. 'dealer' → 'dealer'. */
    public static function forPage(?string $pageKey): ?string
    {
        foreach (self::FORMS as $name => $form) {
            if ($pageKey !== null && $form['page'] === $pageKey) {
                return $name;
            }
        }

        return null;
    }

    public static function max(string $field): int
    {
        return self::MAX[$field] ?? 190;
    }

    /** Nhãn ô: nhãn riêng của form nếu có, không thì nhãn chung. */
    public static function label(string $form, string $field): string
    {
        $key = 'site.lead_forms.'.$form.'.labels.'.$field;

        return trans()->has($key) ? __($key) : __('site.lead_forms.fields.'.$field);
    }

    /** Luật kiểm tra phía server. */
    public static function rules(string $form, string $locale): array
    {
        $rules = [];

        foreach (self::get($form)['fields'] as $field => $options) {
            $base = [($options['required'] ?? false) ? 'required' : 'nullable'];

            $rules[$field] = match ($options['input'] ?? 'text') {
                'files' => ['nullable', 'array', 'max:'.self::MAX_FILES],
                'incoterm' => [...$base, 'string', 'in:'.implode(',', self::INCOTERMS)],
                'email' => [...$base, 'email:rfc', 'max:'.self::max($field)],
                'url' => [...$base, 'string', 'max:'.self::max($field)],
                'tel' => [...$base, 'string', 'max:20', $locale === 'vi'
                    ? 'regex:/^(?:\+?84|0)\d{9,10}$/'   // số Việt Nam
                    : 'regex:/^\+?\d{7,15}$/'],         // số quốc tế
                default => [...$base, 'string', 'max:'.self::max($field)],
            };

            if (($options['input'] ?? null) === 'files') {
                $rules['attachments.*'] = ['file', 'max:'.self::MAX_FILE_KB, 'mimes:'.implode(',', self::FILE_MIMES)];
            }
        }

        return $rules + [
            'product_id' => ['nullable', 'integer'],
            'source_url' => ['nullable', 'string', 'max:2048'],
            'referrer' => ['nullable', 'string', 'max:2048'],
            'utm_source' => ['nullable', 'string', 'max:190'],
            'utm_medium' => ['nullable', 'string', 'max:190'],
            'utm_campaign' => ['nullable', 'string', 'max:190'],
            'gclid' => ['nullable', 'string', 'max:190'],
        ];
    }

    /** Tên ô hiển thị trong thông báo lỗi. */
    public static function attributes(string $form): array
    {
        $names = [];
        foreach (array_keys(self::get($form)['fields']) as $field) {
            $names[$field] = mb_strtolower(self::label($form, $field));
        }
        $names['attachments.*'] = $names['attachments'] ?? 'file';

        return $names;
    }
}
