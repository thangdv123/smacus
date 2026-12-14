<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use Filament\Widgets\ChartWidget;

class LeadsByStatusChart extends ChartWidget
{
    use HasDashboardPeriod;

    protected static ?int $sort = 4;

    protected ?string $maxHeight = '260px';

    private const COLORS = [
        'new' => '#f59e0b',
        'contacted' => '#0ea5e9',
        'quoted' => '#8b5cf6',
        'won' => '#22c55e',
        'lost' => '#9ca3af',
        'spam' => '#ef4444',
    ];

    public function getHeading(): string
    {
        return 'Trạng thái xử lý';
    }

    public function getDescription(): ?string
    {
        return 'Lead tạo trong '.mb_strtolower($this->periodLabel()).', trạng thái hiện tại (có cả spam).';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = $this->leads()
            ->whereBetween('created_at', $this->range())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $cases = LeadStatus::cases();

        return [
            'datasets' => [[
                'label' => 'Số lead',
                'data' => array_map(fn (LeadStatus $s): int => (int) ($counts[$s->value] ?? 0), $cases),
                'backgroundColor' => array_map(fn (LeadStatus $s): string => self::COLORS[$s->value], $cases),
            ]],
            'labels' => array_map(fn (LeadStatus $s): string => $s->getLabel(), $cases),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
            'plugins' => ['legend' => ['display' => true, 'position' => 'right']],
        ];
    }
}
