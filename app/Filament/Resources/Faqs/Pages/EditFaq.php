<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Faqs\Schemas\FaqForm;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaq extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = FaqResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FaqForm::normalizeTarget($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
