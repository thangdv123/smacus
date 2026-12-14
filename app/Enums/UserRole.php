<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Vai trò người dùng admin (CLAUDE.md mục 6, 13).
 */
enum UserRole: string implements HasColor, HasDescription, HasLabel
{
    case Admin = 'admin';
    case SalesVi = 'sales_vi';
    case SalesExport = 'sales_export';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị (admin)',
            self::SalesVi => 'Sale trong nước (sales_vi)',
            self::SalesExport => 'Sale xuất khẩu (sales_export)',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Admin => 'Toàn quyền: sản phẩm, nội dung, lead, cài đặt, người dùng.',
            self::SalesVi => 'Chỉ vào mục Lead, chỉ thấy lead tiếng Việt.',
            self::SalesExport => 'Chỉ vào mục Lead, chỉ thấy lead tiếng Anh.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::SalesVi => 'success',
            self::SalesExport => 'info',
        };
    }

    /** Ngôn ngữ lead được xem; null = tất cả (admin). */
    public function leadLocale(): ?string
    {
        return match ($this) {
            self::Admin => null,
            self::SalesVi => 'vi',
            self::SalesExport => 'en',
        };
    }
}
