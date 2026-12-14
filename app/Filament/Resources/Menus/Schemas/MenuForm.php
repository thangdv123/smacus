<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Models\Menu;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make('Menu hệ thống')
                ->info()
                ->description(fn (?Menu $record): ?string => $record?->systemDescription().' Menu này được giao diện website dùng sẵn nên không xóa được.')
                ->visible(fn (?Menu $record): bool => (bool) $record?->isSystem())
                ->columnSpanFull(),
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Tên menu (chỉ để quản lý)')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('key')
                        ->label('Mã menu')
                        ->helperText('Giao diện website gọi menu theo mã này. Chữ thường không dấu, số, gạch ngang/gạch dưới.')
                        ->required()
                        ->maxLength(50)
                        ->regex('/^[a-z0-9_-]+$/')
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Menu $record): bool => (bool) $record?->isSystem())
                        ->dehydrated(fn (?Menu $record): bool => ! $record?->isSystem())
                        ->validationMessages([
                            'regex' => 'Mã chỉ gồm chữ thường không dấu, số, gạch ngang hoặc gạch dưới.',
                            'unique' => 'Mã này đã được dùng cho menu khác.',
                        ]),
                ]),
        ]);
    }
}
