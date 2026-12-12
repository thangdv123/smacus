<?php

namespace App\Filament\Resources\NewsCategories\Tables;

use App\Models\NewsCategory;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NewsCategoriesTable
{
    public static function configure(Table $table): Table
    {
        // Tính cây 1 lần cho mỗi lần hiển thị bảng.
        $tree = null;
        $nodes = function () use (&$tree): array {
            // Cây của danh mục chưa xóa (con của cha đã xóa thành gốc), rồi tới mục trong thùng rác.
            return $tree ??= NewsCategory::treeNodes() + NewsCategory::treeNodes(withTrashed: true);
        };

        return $table
            // Luôn hiển thị theo thứ tự cây: cha rồi tới các con.
            ->modifyQueryUsing(fn (Builder $query) => NewsCategory::orderByTree(
                $query->with(['translations', 'parent.translations']),
                array_keys($nodes()),
            ))
            ->paginated([25, 50, 100, 'all'])
            ->columns([
                TextColumn::make('name')
                    ->label('Tên danh mục')
                    ->state(function (NewsCategory $record) use ($nodes): ?string {
                        $depth = $nodes()[$record->getKey()]['depth'] ?? 0;
                        $name = $record->translate('vi')?->name;

                        return $depth > 0 ? str_repeat('— ', $depth).$name : $name;
                    })
                    ->weight(fn (NewsCategory $record): ?string => ($nodes()[$record->getKey()]['depth'] ?? 0) === 0 ? 'semibold' : null)
                    ->description(fn (NewsCategory $record): ?string => $record->translate('en')?->name)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('name', "%{$search}%")),
                TextColumn::make('slug')
                    ->label('Slug (vi)')
                    ->state(fn (NewsCategory $record): ?string => $record->translate('vi')?->slug)
                    ->color('gray'),
                TextColumn::make('parent_name')
                    ->label('Danh mục cha')
                    ->state(fn (NewsCategory $record): ?string => $record->parent?->translate('vi')?->name)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (NewsCategory $record): bool => (bool) $record->translate('vi')?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (NewsCategory $record): bool => (bool) $record->translate('en')?->is_published)
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('Hoạt động'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự'),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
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
                        ->before(fn (ForceDeleteBulkAction $action, Collection $records) => self::haltIfHasPosts($action, $records)),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Không cho xóa hẳn danh mục còn bài viết (kể cả bài trong thùng rác).
     *
     * @param  Collection<int, NewsCategory>  $records
     */
    public static function haltIfHasPosts(\Filament\Actions\Action $action, Collection $records): void
    {
        $blocked = $records->filter(fn (NewsCategory $category): bool => $category->hasPosts());

        if ($blocked->isEmpty()) {
            return;
        }

        Notification::make()->danger()
            ->title('Không xóa hẳn được')
            ->body('Còn bài viết trong: '.$blocked->map(fn (NewsCategory $c) => $c->translate('vi')?->name)->join(', ').'. Hãy chuyển bài viết sang danh mục khác trước.')
            ->send();

        $action->halt();
    }
}
