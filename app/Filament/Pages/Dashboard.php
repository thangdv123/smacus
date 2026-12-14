<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

/**
 * Module 15: Bảng điều khiển — thống kê lead (theo quyền xem lead của từng người) + nội dung (chỉ admin).
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Bảng điều khiển';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Khoảng thời gian')
                ->options(HasDashboardPeriod::periodOptions())
                ->default('30')
                ->selectablePlaceholder(false),
        ]);
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
