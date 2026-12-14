<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeadStatsOverview extends StatsOverviewWidget
{
    use HasDashboardPeriod;

    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Lead — '.mb_strtolower($this->periodLabel());
    }

    protected function getDescription(): ?string
    {
        $locale = auth()->user()?->leadLocale();

        return $locale ? 'Chỉ tính lead '.($locale === 'vi' ? 'tiếng Việt' : 'tiếng Anh').' (theo quyền của bạn). Không tính spam.' : 'Không tính lead spam.';
    }

    protected function getStats(): array
    {
        $range = $this->range();
        $daily = $this->dailyCounts();
        $current = array_sum($daily);
        $previous = $this->leadsInRange(static::previousRange($range))->count();

        $quoted = $this->leads()->whereBetween('quoted_at', $range)->count();
        $won = $this->leadsInRange()->where('status', LeadStatus::Won)->count();
        $pending = $this->leads()->where('status', LeadStatus::New)->count();

        return [
            Stat::make('Chưa xử lý (trạng thái Mới)', $pending)
                ->description($pending ? 'Bấm để xem và liên hệ khách' : 'Không còn lead chờ')
                ->descriptionIcon(Heroicon::OutlinedBellAlert)
                ->color($pending ? 'warning' : 'success')
                ->url(LeadResource::getUrl('index', ['tab' => LeadStatus::New->value])),
            Stat::make('Lead mới trong kỳ', $current)
                ->description($this->compare($current, $previous))
                ->descriptionIcon($current >= $previous ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($current >= $previous ? 'success' : 'danger')
                ->chart(array_values($daily)),
            Stat::make('Đã gửi báo giá trong kỳ', $quoted)
                ->description('Theo ngày bấm "Đã gửi báo giá"')
                ->descriptionIcon(Heroicon::OutlinedPaperAirplane)
                ->color('primary'),
            Stat::make('Chốt đơn', $won)
                ->description($current ? 'Tỉ lệ '.round($won / $current * 100, 1).'% lead trong kỳ' : 'Chưa có lead trong kỳ')
                ->descriptionIcon(Heroicon::OutlinedTrophy)
                ->color('success'),
        ];
    }

    private function compare(int $current, int $previous): string
    {
        if ($previous === 0) {
            return $current ? 'Kỳ trước: 0' : 'Bằng kỳ trước';
        }

        $diff = round(($current - $previous) / $previous * 100);

        return ($diff >= 0 ? '+' : '').$diff.'% so với kỳ trước ('.$previous.')';
    }
}
