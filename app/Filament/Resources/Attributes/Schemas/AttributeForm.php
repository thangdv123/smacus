<?php

namespace App\Filament\Resources\Attributes\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\Attribute;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AttributeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Bilingual::tabs(fn (string $locale): array => [
                    Bilingual::uniqueInLocale(
                        TextInput::make('name')
                            ->label('Tên thuộc tính')
                            ->required($locale === Bilingual::REQUIRED_LOCALE)
                            ->maxLength(100)
                            ->placeholder($locale === 'vi' ? 'vd: Chất liệu, Size, Độ dày' : 'e.g. Material, Size, Thickness')
                            ->helperText($locale === Bilingual::REQUIRED_LOCALE
                                ? 'Chỉ là tên thuộc tính. Giá trị (vd: 18mm) nhập riêng ở từng sản phẩm.'
                                : 'Nên nhập để trang tiếng Anh hiển thị đúng.'),
                        locale: $locale,
                        translationTable: 'attribute_translations',
                        column: 'name',
                        foreignKey: 'attribute_id',
                        message: 'Đã có thuộc tính tên này (bản '.Bilingual::LOCALES[$locale].').',
                    ),
                ]),

                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->helperText('Số nhỏ hiển thị trước. Có thể kéo-thả để sắp xếp ở danh sách.')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->default(fn (): int => (int) Attribute::max('sort_order') + 1),
                    ]),
            ]);
    }
}
