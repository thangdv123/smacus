<?php

namespace App\Filament\Resources\Attributes\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Attributes\AttributeResource;
use App\Filament\Resources\Attributes\Tables\AttributesTable;
use App\Models\Attribute;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAttribute extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = AttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(fn (DeleteAction $action, Attribute $record) => AttributesTable::haltIfInUse($action, collect([$record]))),
        ];
    }
}
