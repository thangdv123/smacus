<?php

namespace App\Filament\Resources\ProductCategories\Tables;

use App\Models\ProductCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class ProductCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'parent.translations']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Tên danh mục')
                    ->state(fn (ProductCategory $record): ?string => $record->translate('vi')?->name)
                    ->description(fn (ProductCategory $record): ?string => $record->translate('en')?->name)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('name', "%{$search}%")),
                TextColumn::make('slug')
                    ->label('Slug (vi)')
                    ->state(fn (ProductCategory $record): ?string => $record->translate('vi')?->slug)
                    ->color('gray'),
                TextColumn::make('parent_name')
                    ->label('Danh mục cha')
                    ->state(fn (ProductCategory $record): ?string => $record->parent?->translate('vi')?->name)
                    ->placeholder('—'),
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (ProductCategory $record): bool => (bool) $record->translate('vi')?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (ProductCategory $record): bool => (bool) $record->translate('en')?->is_published)
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('Hoạt động'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Hoạt động'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make()
                        ->before(function (ForceDeleteBulkAction $action, Collection $records): void {
                            $blocked = $records->filter(fn (ProductCategory $c): bool => $c->hasProducts());

                            if ($blocked->isNotEmpty()) {
                                Notification::make()->danger()
                                    ->title('Không xóa hẳn được')
                                    ->body('Còn sản phẩm trong: '.$blocked->map(fn (ProductCategory $c) => $c->translate('vi')?->name)->join(', ').'. Hãy chuyển sản phẩm sang danh mục khác trước.')
                                    ->send();
                                $action->halt();
                            }
                        }),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
