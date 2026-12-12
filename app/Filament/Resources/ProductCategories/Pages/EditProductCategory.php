<?php

namespace App\Filament\Resources\ProductCategories\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\ProductCategories\ProductCategoryResource;
use App\Models\ProductCategory;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProductCategory extends EditRecord
{
    use HasBilingualForm;

    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make()
                ->before(function (ForceDeleteAction $action, ProductCategory $record): void {
                    if ($record->hasProducts()) {
                        Notification::make()->danger()
                            ->title('Không xóa hẳn được')
                            ->body('Danh mục vẫn còn sản phẩm (kể cả trong thùng rác). Hãy chuyển sản phẩm sang danh mục khác trước.')
                            ->send();
                        $action->halt();
                    }
                }),
            RestoreAction::make(),
        ];
    }
}
