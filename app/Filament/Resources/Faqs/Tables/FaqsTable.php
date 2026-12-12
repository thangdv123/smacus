<?php

namespace App\Filament\Resources\Faqs\Tables;

use App\Models\Faq;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FaqsTable
{
    public static function configure(Table $table, bool $withTarget = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'faqable.translations']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns(array_values(array_filter([
                TextColumn::make('question')
                    ->label('Câu hỏi')
                    ->state(fn (Faq $record): ?string => $record->translate('vi', false)?->question)
                    ->description(fn (Faq $record): ?string => $record->translate('en', false)?->question)
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('question', "%{$search}%")),
                $withTarget ? TextColumn::make('target')
                    ->label('Gắn vào')
                    ->state(fn (Faq $record): string => $record->targetLabel())
                    ->badge()
                    ->color(fn (Faq $record): string => $record->faqable_type ? 'info' : 'gray')
                    ->wrap() : null,
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (Faq $record): bool => (bool) $record->translate('vi', false)?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (Faq $record): bool => (bool) $record->translate('en', false)?->is_published)
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('Hoạt động'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])))
            ->filters($withTarget ? [
                SelectFilter::make('faqable_type')
                    ->label('Gắn vào')
                    ->options(['general' => 'FAQ chung', ...Faq::TARGET_TYPES])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'general' => $query->whereNull('faqable_type'),
                        default => $query->where('faqable_type', $data['value']),
                    }),
            ] : [])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
