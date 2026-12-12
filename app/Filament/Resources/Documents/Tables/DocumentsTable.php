<?php

namespace App\Filament\Resources\Documents\Tables;

use App\Models\Document;
use App\Models\Faq;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['media', 'product.translations']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Tên tài liệu')
                    ->weight('medium')
                    ->description(fn (Document $record): string => $record->media
                        ? $record->media->original_name.' · '.$record->media->humanSize()
                        : '⚠ Thiếu file (đã bị xóa khỏi thư viện)')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->formatStateUsing(fn (string $state): string => Document::TYPES[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => $state === 'catalogue' ? 'primary' : 'info'),
                TextColumn::make('locale')
                    ->label('Ngôn ngữ')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('product_name')
                    ->label('Sản phẩm')
                    ->state(fn (Document $record): ?string => $record->product ? Faq::nameOf($record->product) : null)
                    ->placeholder('Tài liệu chung')
                    ->wrap(),
                TextColumn::make('download_count')
                    ->label('Lượt tải')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('link')
                    ->label('Link tải')
                    ->state(fn (Document $record): string => $record->downloadUrl())
                    ->copyable()
                    ->copyMessage('Đã sao chép link')
                    ->limit(30)
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')
                    ->label('Cho phép tải'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Loại')->options(Document::TYPES),
                SelectFilter::make('locale')->label('Ngôn ngữ')->options(Document::LOCALES),
                SelectFilter::make('product_id')
                    ->label('Sản phẩm')
                    ->options(fn (): array => Product::query()->with('translations')->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (Product $product): array => [$product->getKey() => Faq::nameOf($product)])
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Xem file')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    // Mở thẳng file trong thư viện (không tính lượt tải).
                    ->url(fn (Document $record): ?string => $record->media?->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Document $record): bool => $record->media !== null),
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
