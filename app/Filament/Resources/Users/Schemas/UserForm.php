<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Module 13 — Người dùng & vai trò. Không tự đổi vai trò / tự khóa chính mình.
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $isSelf = fn (?User $record): bool => $record !== null && $record->is(auth()->user());

        return $schema
            ->components([
                Section::make('Tài khoản')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Họ tên')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email đăng nhập')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Email này đã có tài khoản.']),
                        TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Mật khẩu' : 'Mật khẩu mới')
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Để trống nếu không đổi mật khẩu.' : 'Tối thiểu 8 ký tự.')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->confirmed()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->autocomplete('new-password'),
                        TextInput::make('password_confirmation')
                            ->label('Nhập lại mật khẩu')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(false)
                            ->autocomplete('new-password'),
                    ]),

                Section::make('Phân quyền')
                    ->columnSpanFull()
                    ->schema([
                        Radio::make('role')
                            ->label('Vai trò')
                            ->options(UserRole::class)
                            ->default(UserRole::SalesVi)
                            ->required()
                            ->disabled($isSelf)
                            ->helperText(fn (?User $record): ?string => $isSelf($record) ? 'Không tự đổi vai trò của chính mình (tránh mất quyền admin).' : null),
                        Toggle::make('is_active')
                            ->label('Cho phép đăng nhập')
                            ->helperText('Tắt khi nhân viên nghỉ việc: tài khoản không đăng nhập được nữa nhưng lịch sử lead vẫn giữ.')
                            ->default(true)
                            ->disabled($isSelf),
                    ]),
            ]);
    }
}
