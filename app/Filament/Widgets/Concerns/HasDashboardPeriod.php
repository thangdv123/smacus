<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;

/**
 * Khoảng thời gian chọn ở đầu Bảng điều khiển + truy vấn lead theo quyền người xem.
 */
trait HasDashboardPeriod
{
    use InteractsWithPageFilters;

    public static function periodOptions(): array
    {
        return [
            '7' => '7 ngày qua',
            '30' => '30 ngày qua',
            '90' => '90 ngày qua',
            'this_month' => 'Tháng này',
            'last_month' => 'Tháng trước',
            '365' => '12 tháng qua',
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [đầu ngày bắt đầu, cuối ngày kết thúc] */
    public static function periodRange(?string $period): array
    {
        $today = CarbonImmutable::now();

        return match ($period) {
            'this_month' => [$today->startOfMonth(), $today->endOfDay()],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            '7', '90', '365' => [$today->subDays((int) $period - 1)->startOfDay(), $today->endOfDay()],
            default => [$today->subDays(29)->startOfDay(), $today->endOfDay()],
        };
    }

    /** Kỳ liền trước, cùng số ngày (để so sánh tăng/giảm). */
    public static function previousRange(array $range): array
    {
        [$start, $end] = $range;
        $days = (int) $start->diffInDays($end->startOfDay()) + 1;

        return [$start->subDays($days), $start->subSecond()];
    }

    protected function period(): ?string
    {
        return $this->pageFilters['period'] ?? '30';
    }

    protected function range(): array
    {
        return static::periodRange($this->period());
    }

    protected function periodLabel(): string
    {
        return static::periodOptions()[$this->period()] ?? '30 ngày qua';
    }

    /** Lead người đang xem được phép thấy (sale chỉ thấy đúng ngôn ngữ). */
    protected function leads(): Builder
    {
        return Lead::query()->visibleTo(auth()->user());
    }

    /** Lead tạo trong kỳ, bỏ spam. */
    protected function leadsInRange(?array $range = null): Builder
    {
        return $this->leads()
            ->whereBetween('created_at', $range ?? $this->range())
            ->where('status', '!=', LeadStatus::Spam);
    }

    /** Số lead (bỏ spam) theo từng ngày trong kỳ: ['Y-m-d' => n]. */
    protected function dailyCounts(?Builder $query = null, ?array $range = null): array
    {
        [$start, $end] = $range ?? $this->range();

        $counts = ($query ?? $this->leadsInRange([$start, $end]))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = [];
        foreach (CarbonPeriod::create($start->startOfDay(), $end->startOfDay()) as $day) {
            $days[$day->format('Y-m-d')] = (int) ($counts[$day->format('Y-m-d')] ?? 0);
        }

        return $days;
    }
}
