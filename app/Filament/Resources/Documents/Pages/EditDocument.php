<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label('Xem file')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (Document $record): ?string => $record->media?->url(), shouldOpenInNewTab: true)
                ->visible(fn (Document $record): bool => $record->media !== null),
            DeleteAction::make(),
        ];
    }
}
