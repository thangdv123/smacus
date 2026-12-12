<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Loại lead theo form gửi (CLAUDE.md mục 6, 8).
 */
enum LeadType: string implements HasColor, HasLabel
{
    case Quote = 'quote';
    case Dealer = 'dealer';
    case ExportRfq = 'export_rfq';
    case Sample = 'sample';
    case Oem = 'oem';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quote => 'Yêu cầu báo giá',
            self::Dealer => 'Đăng ký đại lý',
            self::ExportRfq => 'RFQ xuất khẩu',
            self::Sample => 'Xin mẫu',
            self::Oem => 'OEM',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Quote => 'primary',
            self::Dealer => 'success',
            self::ExportRfq => 'info',
            self::Sample => 'warning',
            self::Oem => 'gray',
        };
    }
}
