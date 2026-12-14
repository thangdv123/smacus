<?php

namespace App\Filament\Resources\Redirects\Tables;

use App\Models\Redirect;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('old_url')
                    ->label('Đường dẫn cũ')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->wrap(),
                TextColumn::make('new_url')
                    ->label('Chuyển tới')
                    ->searchable()
                    ->url(fn (Redirect $record): string => $record->isExternal() ? $record->new_url : url($record->new_url), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->wrap(),
                TextColumn::make('status_code')
                    ->label('Loại')
                    ->badge()
                    ->color(fn (int $state): string => $state === 301 ? 'success' : 'warning')
                    ->alignCenter(),
                TextColumn::make('is_auto')
                    ->label('Nguồn')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Tự động' : 'Tạo tay')
                    ->color(fn (bool $state): string => $state ? 'info' : 'gray'),
                TextColumn::make('hits')
                    ->label('Lượt')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('last_hit_at')
                    ->label('Lần gần nhất')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label('Bật'),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_auto')
                    ->label('Nguồn')
                    ->trueLabel('Tự động (đổi slug)')
                    ->falseLabel('Tạo tay'),
                SelectFilter::make('status_code')
                    ->label('Loại')
                    ->options(Redirect::STATUS_CODES),
                TernaryFilter::make('is_active')
                    ->label('Trạng thái')
                    ->trueLabel('Đang bật')
                    ->falseLabel('Đang tắt'),
            ])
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
