<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'category.translations', 'coverImage.media']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('cover')
                    ->label('Ảnh')
                    ->state(fn (Product $record): ?string => $record->coverImage?->media?->url('thumb'))
                    ->imageSize(48)
                    ->square(),
                TextColumn::make('code')
                    ->label('Mã')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->state(fn (Product $record): ?string => $record->translate('vi')?->name)
                    ->description(fn (Product $record): ?string => $record->translate('en')?->name)
                    ->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('name', "%{$search}%")),
                TextColumn::make('category_name')
                    ->label('Danh mục')
                    ->state(fn (Product $record): ?string => $record->category?->translate('vi')?->name)
                    ->badge()
                    ->color('gray'),
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (Product $record): bool => (bool) $record->translate('vi')?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (Product $record): bool => (bool) $record->translate('en')?->is_published)
                    ->boolean(),
                ToggleColumn::make('is_featured')
                    ->label('Nổi bật'),
                ToggleColumn::make('is_active')
                    ->label('Hoạt động'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('product_category_id')
                    ->label('Danh mục')
                    ->options(fn (): array => ProductCategory::treeOptions())
                    ->searchable()
                    // Chọn danh mục cha thì hiện cả sản phẩm của danh mục con.
                    ->query(function (Builder $query, array $data): Builder {
                        $category = filled($data['value'] ?? null) ? ProductCategory::withTrashed()->find($data['value']) : null;

                        return $category
                            ? $query->whereIn('product_category_id', [$category->getKey(), ...$category->descendantIds()])
                            : $query;
                    }),
                TernaryFilter::make('is_featured')
                    ->label('Nổi bật'),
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
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
