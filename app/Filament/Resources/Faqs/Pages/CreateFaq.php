<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Faqs\Schemas\FaqForm;
use Filament\Resources\Pages\CreateRecord;

class CreateFaq extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = FaqResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FaqForm::normalizeTarget($data);
    }
}
