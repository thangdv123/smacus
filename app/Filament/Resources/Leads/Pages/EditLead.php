<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Tables\LeadsTable;
use App\Models\Lead;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    public function getTitle(): string
    {
        /** @var Lead $lead */
        $lead = $this->getRecord();

        return 'Lead #'.$lead->getKey().': '.$lead->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            LeadsTable::markQuotedAction()
                ->after(fn () => $this->refreshFormData(['status'])),
            DeleteAction::make(),
        ];
    }
}
