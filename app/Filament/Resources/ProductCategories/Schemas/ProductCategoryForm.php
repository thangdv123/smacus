<?php

namespace App\Filament\Resources\ProductCategories\Schemas;

use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Support\Bilingual;
use App\Models\ProductCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductCategoryForm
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
                            ->options(fn (?ProductCategory $record): array => self::parentOptions($record))
                            ->searchable(),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Đang hoạt động')
                            ->default(true)
                            ->inline(false),
                        MediaPicker::make('image_id')
                            ->label('Ảnh đại diện danh mục')
                            ->helperText('Dùng chung tiếng Việt/English. Hiện ở băng chuyền "Danh mục sản phẩm" trang chủ; trống thì lấy ảnh OG, rồi đến ảnh sản phẩm đầu tiên. Nên dùng ảnh ngang (khoảng 16:10).')
                            ->columnSpanFull(),
                    ]),

                Bilingual::tabs(fn (string $locale): array => [
                    ...Bilingual::nameAndSlug(
                        locale: $locale,
                        translationTable: 'product_category_translations',
                        foreignKey: 'product_category_id',
                        otherFields: ['description', 'seo_title', 'seo_description', 'og_image_id', 'is_published'],
                        nameLabel: 'Tên danh mục',
                    ),
                    Textarea::make('description')
                        ->label('Mô tả')
                        ->rows(4),
                    Bilingual::seo(),
                    Bilingual::publishedToggle($locale),
                ]),
            ]);
    }

    /**
     * Danh mục có thể làm cha: trừ chính nó và các danh mục con/cháu của nó.
     *
     * @return array<int, string>
     */
    private static function parentOptions(?ProductCategory $record): array
    {
        return ProductCategory::query()
            ->with('translations')
            ->when($record?->exists, fn ($query) => $query->whereKeyNot([$record->getKey(), ...$record->descendantIds()]))
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (ProductCategory $category): array => [
                $category->getKey() => $category->translate('vi')?->name ?? "#{$category->getKey()}",
            ])
            ->all();
    }
}
