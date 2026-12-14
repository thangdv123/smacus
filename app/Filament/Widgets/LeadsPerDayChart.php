<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class LeadsPerDayChart extends ChartWidget
{
    use HasDashboardPeriod;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    private const COLORS = ['vi' => '#f59e0b', 'en' => '#3b82f6'];

    public function getHeading(): string
    {
        return 'Lead mới theo '.($this->byMonth() ? 'tháng' : 'ngày').' — '.mb_strtolower($this->periodLabel());
    }

    public function getDescription(): ?string
    {
        return 'Tách theo ngôn ngữ của form khách gửi. Không tính spam.';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $userLocale = auth()->user()?->leadLocale();
        $locales = $userLocale ? [$userLocale] : ['vi', 'en'];

        $datasets = [];
        $labels = [];
        foreach ($locales as $locale) {
            $counts = $this->group($this->dailyCounts($this->leadsInRange()->where('locale', $locale)));
            $labels = array_keys($counts);
            $datasets[] = [
                'label' => $locale === 'vi' ? 'Tiếng Việt' : 'Tiếng Anh',
                'data' => array_values($counts),
                'borderColor' => self::COLORS[$locale],
                'backgroundColor' => self::COLORS[$locale].'33',
                'fill' => true,
                'tension' => 0.3,
            ];
        }

        return ['datasets' => $datasets, 'labels' => $labels];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => true]],
        ];
    }

    private function byMonth(): bool
    {
        return $this->period() === '365';
    }

    /** ['Y-m-d' => n] → nhãn 'd/m' (hoặc 'm/Y' khi xem 12 tháng). */
    private function group(array $daily): array
    {
        $out = [];
        foreach ($daily as $day => $n) {
            $key = Carbon::parse($day)->format($this->byMonth() ? 'm/Y' : 'd/m');
            $out[$key] = ($out[$key] ?? 0) + $n;
        }

        return $out;
    }
}
