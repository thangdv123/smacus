<?php

namespace App\Filament\Resources\NewsCategories\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\NewsCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NewsCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('parent_id')
                            ->label('Danh mục cha')
                            ->placeholder('Không có (danh mục gốc)')
                            ->options(fn (?NewsCategory $record): array => self::parentOptions($record))
                            ->searchable(),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->helperText('Số nhỏ hiển thị trước (trong cùng danh mục cha).')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->default(fn (): int => (int) NewsCategory::withTrashed()->max('sort_order') + 1),
                        Toggle::make('is_active')
                            ->label('Đang hoạt động')
                            ->default(true)
                            ->inline(false),
                        Bilingual::ogImage('Dùng chung cho bản Tiếng Việt và English. Nên dùng ảnh ngang, tối thiểu 1200 × 630 px.')
                            ->columnSpanFull(),
                    ]),

                Bilingual::tabs(fn (string $locale): array => [
                    ...Bilingual::nameAndSlug(
                        locale: $locale,
                        translationTable: 'news_category_translations',
                        foreignKey: 'news_category_id',
                        otherFields: ['description', 'seo_title', 'seo_description', 'is_published'],
                        nameLabel: 'Tên danh mục',
                    ),
                    Textarea::make('description')
                        ->label('Mô tả')
                        ->rows(4),
                    Bilingual::seo(withOgImage: false),
                    Bilingual::publishedToggle($locale),
                ]),
            ]);
    }

    /**
     * Có thể làm cha: trừ chính nó và các danh mục con/cháu của nó. Hiện đủ đường dẫn "Cha / Con".
     *
     * @return array<int, string>
     */
    private static function parentOptions(?NewsCategory $record): array
    {
        $exclude = $record?->exists ? [$record->getKey(), ...$record->descendantIds()] : [];

        return array_diff_key(NewsCategory::treeOptions(), array_flip($exclude));
    }
}
