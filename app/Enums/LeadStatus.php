<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Trạng thái lead (nhãn tiếng Việt theo CLAUDE.md mục 6).
 */
enum LeadStatus: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';
    case Spam = 'spam';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Mới',
            self::Contacted => 'Đã liên hệ',
            self::Quoted => 'Đã gửi báo giá',
            self::Won => 'Chốt đơn',
            self::Lost => 'Không thành công',
            self::Spam => 'Spam',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Contacted => 'info',
            self::Quoted => 'primary',
            self::Won => 'success',
            self::Lost => 'gray',
            self::Spam => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::New => Heroicon::OutlinedSparkles,
            self::Contacted => Heroicon::OutlinedPhone,
            self::Quoted => Heroicon::OutlinedPaperAirplane,
            self::Won => Heroicon::OutlinedCheckBadge,
            self::Lost => Heroicon::OutlinedXCircle,
            self::Spam => Heroicon::OutlinedNoSymbol,
        };
    }

    /** Còn đang xử lý: được bấm nhanh "Đánh dấu đã gửi báo giá". */
    public function canMarkQuoted(): bool
    {
        return in_array($this, [self::New, self::Contacted], true);
    }
}
