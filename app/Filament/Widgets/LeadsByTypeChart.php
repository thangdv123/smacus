<?php

namespace App\Filament\Widgets;

use App\Enums\LeadType;
use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;

class LeadsByTypeChart extends ChartWidget
{
    use HasDashboardPeriod;

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return 'Lead theo loại form';
    }

    public function getDescription(): ?string
    {
        return Str::ucfirst($this->periodLabel()).'. Không tính spam.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $counts = $this->leadsInRange()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $cases = LeadType::cases();

        return [
            'datasets' => [[
                'label' => 'Số lead',
                'data' => array_map(fn (LeadType $t): int => (int) ($counts[$t->value] ?? 0), $cases),
                'backgroundColor' => '#f59e0b',
                'borderRadius' => 4,
            ]],
            'labels' => array_map(fn (LeadType $t): string => $t->getLabel(), $cases),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}
