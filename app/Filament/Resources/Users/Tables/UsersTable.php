<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('assignedLeads'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->weight('medium')
                    ->description(fn (User $record): ?string => $record->is(auth()->user()) ? '(bạn)' : null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('role')
                    ->label('Vai trò')
                    ->badge(),
                TextColumn::make('assigned_leads_count')
                    ->label('Lead phụ trách')
                    ->alignCenter(),
                ToggleColumn::make('is_active')
                    ->label('Cho phép đăng nhập')
                    // Không tự khóa chính mình.
                    ->disabled(fn (User $record): bool => $record->is(auth()->user())),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->label('Vai trò')->options(UserRole::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Lead đang phụ trách sẽ thành "Chưa phân công". Nên tắt "Cho phép đăng nhập" thay vì xóa để giữ lịch sử.'),
            ]);
    }
}
