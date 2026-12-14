<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\Menu;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        $system = array_keys(Menu::SYSTEM_MENUS);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount('items')
                // Menu hệ thống lên đầu, theo thứ tự khai báo.
                ->orderByRaw('FIELD(`key`, '.implode(',', array_map(fn ($k) => "'{$k}'", array_reverse($system))).') DESC')
                ->orderBy('name'))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Menu')
                    ->weight('medium')
                    ->description(fn (Menu $record): ?string => $record->systemDescription()),
                TextColumn::make('key')
                    ->label('Mã')
                    ->badge()
                    ->color(fn (Menu $record): string => $record->isSystem() ? 'primary' : 'gray'),
                TextColumn::make('items_count')
                    ->label('Số mục')
                    ->alignCenter(),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                EditAction::make()->label('Sửa các mục'),
                DeleteAction::make()
                    ->hidden(fn (Menu $record): bool => $record->isSystem())
                    ->modalDescription('Xóa menu sẽ xóa luôn các mục bên trong.'),
            ]);
    }
}
