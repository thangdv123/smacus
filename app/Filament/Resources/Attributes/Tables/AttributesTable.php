<?php

namespace App\Filament\Resources\Attributes\Tables;

use App\Models\Attribute;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AttributesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('translations'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name_vi')
                    ->label('Tên (Tiếng Việt)')
                    ->state(fn (Attribute $record): ?string => $record->translate('vi')?->name)
                    ->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('name', "%{$search}%")),
                TextColumn::make('name_en')
                    ->label('Tên (English)')
                    ->state(fn (Attribute $record): ?string => $record->translate('en')?->name)
                    ->placeholder('Chưa có tên tiếng Anh'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(fn (DeleteAction $action, Attribute $record) => self::haltIfInUse($action, collect([$record]))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(fn (DeleteBulkAction $action, Collection $records) => self::haltIfInUse($action, $records)),
                ]),
            ]);
    }

    /**
     * Không cho xóa thuộc tính đang được sản phẩm dùng (kể cả sản phẩm trong thùng rác).
     *
     * @param  Collection<int, Attribute>  $records
     */
    public static function haltIfInUse(Action $action, Collection $records): void
    {
        $blocked = $records->filter(fn (Attribute $attribute): bool => $attribute->isInUse());

        if ($blocked->isEmpty()) {
            return;
        }

        Notification::make()->danger()
            ->title('Không xóa được thuộc tính')
            ->body('Đang được sản phẩm dùng: '.$blocked->map(fn (Attribute $a) => $a->translate('vi', false)?->name)->join(', ').'. Hãy bỏ thuộc tính này khỏi các sản phẩm trước (kể cả sản phẩm trong thùng rác).')
            ->send();

        $action->halt();
    }
}
