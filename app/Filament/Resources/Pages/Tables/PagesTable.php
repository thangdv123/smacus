<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        $systemKeys = array_keys(Page::SYSTEM_PAGES);

        return $table
            // Trang hệ thống trước (theo thứ tự định sẵn), rồi trang tự tạo mới nhất.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('translations')
                ->orderByRaw('`key` IS NULL')
                ->orderByRaw("FIELD(`key`, '".implode("','", $systemKeys)."')")
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->state(fn (Page $record): ?string => $record->translate('vi', false)?->title)
                    ->description(fn (Page $record): ?string => $record->translate('en', false)?->title)
                    ->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('title', "%{$search}%")),
                TextColumn::make('key')
                    ->label('Loại')
                    ->state(fn (Page $record): string => $record->isSystem() ? 'Hệ thống: '.$record->key : 'Tự tạo')
                    ->badge()
                    ->color(fn (Page $record): string => $record->isSystem() ? 'info' : 'gray'),
                TextColumn::make('slug')
                    ->label('Slug (vi / en)')
                    ->state(fn (Page $record): string => ($record->translate('vi', false)?->slug ?? '—').' / '.($record->translate('en', false)?->slug ?? '—'))
                    ->color('gray'),
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (Page $record): bool => (bool) $record->translate('vi', false)?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (Page $record): bool => (bool) $record->translate('en', false)?->is_published)
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('system')
                    ->label('Loại trang')
                    ->placeholder('Tất cả')
                    ->trueLabel('Trang hệ thống')
                    ->falseLabel('Trang tự tạo')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('key'),
                        false: fn (Builder $query) => $query->whereNull('key'),
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Page $record): bool => $record->isSystem() || $record->trashed()),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(fn (DeleteBulkAction $action, Collection $records) => self::haltIfSystem($action, $records)),
                    ForceDeleteBulkAction::make()
                        ->before(fn (ForceDeleteBulkAction $action, Collection $records) => self::haltIfSystem($action, $records)),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @param  Collection<int, Page>  $records
     */
    public static function haltIfSystem(Action $action, Collection $records): void
    {
        $system = $records->filter(fn (Page $page): bool => $page->isSystem());

        if ($system->isEmpty()) {
            return;
        }

        Notification::make()->danger()
            ->title('Không xóa được trang hệ thống')
            ->body('Bỏ chọn các trang: '.$system->map(fn (Page $p) => $p->translate('vi', false)?->title ?? $p->key)->join(', ').'. Trang hệ thống chỉ sửa nội dung.')
            ->send();

        $action->halt();
    }
}
