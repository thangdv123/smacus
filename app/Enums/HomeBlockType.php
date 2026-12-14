<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum HomeBlockType: string implements HasDescription, HasLabel
{
    case Slide = 'slide';
    case Step = 'step';
    case Feature = 'feature';
    case Testimonial = 'testimonial';
    case Partner = 'partner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Slide => 'Slide banner đầu trang',
            self::Step => 'Quy trình (các bước)',
            self::Feature => 'Vì sao chọn chúng tôi',
            self::Testimonial => 'Khách hàng nói gì',
            self::Partner => 'Đối tác',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Slide => 'Ảnh lớn chạy tự động đầu trang chủ (ảnh ngang, nên từ 1920×800). Dòng nhỏ phía trên, tiêu đề lớn, mô tả, nút bấm. Chưa có slide nào thì dùng banner trong Cài đặt.',
            self::Step => 'Các bước làm việc với khách (nên 3 bước). Ảnh minh họa hoặc icon, tiêu đề, mô tả ngắn.',
            self::Feature => 'Điểm mạnh / cam kết (nên 4 mục). Icon, tiêu đề, mô tả ngắn.',
            self::Testimonial => 'Nhận xét THẬT của khách hàng (có sự đồng ý của khách). Ảnh, tên, chức vụ / công ty, nội dung.',
            self::Partner => 'Logo đối tác / khách hàng tiêu biểu (có sự đồng ý). Tên dùng làm chữ thay thế cho logo.',
        };
    }

    /** Các loại quản lý ở "Khối trang chủ" (slide có mục riêng: Giao diện → Slide banner). */
    public static function blockCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $t) => $t !== self::Slide));
    }

    public function titleLabel(): string
    {
        return match ($this) {
            self::Testimonial => 'Tên khách hàng',
            self::Partner => 'Tên đối tác',
            self::Slide => 'Tiêu đề lớn',
            default => 'Tiêu đề',
        };
    }

    public function usesIcon(): bool
    {
        return in_array($this, [self::Step, self::Feature], true);
    }

    /** Hiện ở bản ngôn ngữ chưa dịch không? (logo đối tác không cần dịch) */
    public function needsTranslation(): bool
    {
        return $this !== self::Partner;
    }

    /** Icon có sẵn để chọn (khi không dùng ảnh). */
    public static function icons(): array
    {
        return [
            'chat' => 'Tư vấn / trao đổi',
            'swatch' => 'Mẫu mã / màu sắc',
            'doc' => 'Báo giá / hợp đồng',
            'factory' => 'Nhà máy / sản xuất',
            'cube' => 'Sản phẩm / đóng gói',
            'truck' => 'Vận chuyển / giao hàng',
            'wrench' => 'Thi công / lắp đặt',
            'shield' => 'Bảo hành / an toàn',
            'check-badge' => 'Chất lượng / kiểm định',
            'sparkles' => 'Thẩm mỹ / sáng tạo',
            'globe' => 'Xuất khẩu / toàn cầu',
        ];
    }
}
