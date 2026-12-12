<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Nhân viên nhập lead thủ công (khách gọi điện, nhắn Zalo…).
 */
class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    protected static ?string $title = 'Nhập lead thủ công';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source_url'] = 'Nhập tay bởi '.auth()->user()?->name;

        return $data;
    }
}
