<?php

namespace App\Filament\Resources\HomeBlocks\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\HomeBlocks\HomeBlockResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHomeBlock extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = HomeBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): ?string
    {
        return HomeBlockResource::getUrl('index', ['tab' => $this->getRecord()->type->value]);
    }
}
