<?php

namespace App\Filament\Resources\NewsCategories\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\NewsCategories\NewsCategoryResource;
use App\Filament\Resources\NewsCategories\Tables\NewsCategoriesTable;
use App\Models\NewsCategory;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsCategory extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = NewsCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make()
                ->before(fn (ForceDeleteAction $action, NewsCategory $record) => NewsCategoriesTable::haltIfHasPosts($action, collect([$record]))),
            RestoreAction::make(),
        ];
    }
}
