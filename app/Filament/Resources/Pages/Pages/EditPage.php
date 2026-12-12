<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->hidden(fn (Page $record): bool => $record->isSystem()),
            ForceDeleteAction::make()->hidden(fn (Page $record): bool => $record->isSystem() || ! $record->trashed()),
            RestoreAction::make(),
        ];
    }
}
