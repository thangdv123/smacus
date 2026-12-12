<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Support\LeadCsvExporter;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Xuất CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->tooltip('Xuất các lead đang hiển thị theo bộ lọc / tìm kiếm hiện tại')
                ->action(fn () => LeadCsvExporter::download($this->getFilteredSortedTableQuery())),
            CreateAction::make()->label('Nhập lead'),
        ];
    }

    /** Tab nhanh theo trạng thái. */
    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Tất cả')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', LeadStatus::Spam)),
        ];

        foreach ([LeadStatus::New, LeadStatus::Contacted, LeadStatus::Quoted, LeadStatus::Won, LeadStatus::Lost, LeadStatus::Spam] as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->icon($status->getIcon())
                ->badge($status === LeadStatus::New ? (Lead::newCount() ?: null) : null)
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
