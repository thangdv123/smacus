<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Mẫu giao diện public (chọn ở admin: Giao diện → Mẫu giao diện, lưu settings 'site_theme').
 * Các mẫu dùng chung bố cục; khác nhau ở header và/hoặc bảng màu (biến CSS ghi đè theo <html data-theme> ở resources/css/app.css).
 * Thêm mẫu mới: thêm vào THEMES rồi xử lý khác biệt trong layout (components/layouts/site.blade.php).
 */
class SiteTheme
{
    public const SETTING = 'site_theme';

    public const DEFAULT = 'mau-1';

    /** @var array<string, array{0: string, 1: string}> mã => [tên, mô tả] */
    public const THEMES = [
        'mau-1' => ['Mẫu 1 — Header xanh navy', 'Header nền xanh navy đậm, logo trắng (git tag mau-1).'],
        'mau-2' => ['Mẫu 2 — Header trắng', 'Cùng tông màu với Mẫu 1, nhưng header nền trắng và logo màu xanh để logo nổi bật.'],
        'mau-3' => ['Mẫu 3 — Đen than + vàng chanh', 'Tông màu theo trang tham khảo: header, footer đen than; nút vàng chanh chữ tối; chữ nhấn olive. Logo trắng.'],
        'mau-4' => ['Mẫu 4 — Ngũ hành', 'Phối đủ 5 hành, logo navy giữ nguyên, header trắng: Thủy = navy (nền tối), Kim = trắng/bạc (nền sáng), Thổ = vàng #eeaf39 (nút), Mộc = xanh ngọc (chữ nhấn), Hỏa = đỏ son (điểm nhỏ: gọi điện, hotline). Vạch 5 màu dưới tiêu đề.'],
    ];

    public static function current(): string
    {
        $theme = Setting::get(self::SETTING);

        return isset(self::THEMES[$theme]) ? $theme : self::DEFAULT;
    }

    /** Header nền sáng (logo màu thường, chữ menu tối). */
    public static function lightHeader(string $theme): bool
    {
        return in_array($theme, ['mau-2', 'mau-4'], true);
    }
}
