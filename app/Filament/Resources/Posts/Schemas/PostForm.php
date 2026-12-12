<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Support\Bilingual;
use App\Models\NewsCategory;
use App\Models\Product;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Module 8 — Bài viết: nội dung Việt/Anh, ảnh bìa, ngày đăng, SEO, sản phẩm liên quan.
 */
class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('news_category_id')
                            ->label('Danh mục')
                            ->options(fn (): array => NewsCategory::treeOptions())
                            ->searchable()
                            ->required()
                            ->validationMessages(['required' => 'Vui lòng chọn danh mục.']),
                        DateTimePicker::make('published_at')
                            ->label('Ngày đăng')
                            ->helperText('Hiển thị trên bài viết và dùng để sắp xếp tin mới nhất.')
                            ->native(false)
                            ->displayFormat('d/m/Y H:i')
                            ->seconds(false)
                            ->default(fn () => now()->startOfMinute())
                            ->required()
                            ->validationMessages(['required' => 'Vui lòng chọn ngày đăng.']),
                        MediaPicker::make('cover_image_id')
                            ->label('Ảnh bìa')
                            ->helperText('Hiện ở danh sách tin và đầu bài viết. Dùng chung cho bản Tiếng Việt và English.'),
                        Bilingual::ogImage('Dùng chung cho bản Tiếng Việt và English. Để trống sẽ dùng ảnh bìa. Nên dùng ảnh ngang, tối thiểu 1200 × 630 px.'),
                        self::relatedProducts()
                            ->columnSpanFull(),
                    ]),

                Bilingual::tabs(fn (string $locale): array => [
                    ...Bilingual::nameAndSlug(
                        locale: $locale,
                        translationTable: 'post_translations',
                        foreignKey: 'post_id',
                        otherFields: ['excerpt', 'content', 'seo_title', 'seo_description', 'is_published'],
                        nameLabel: 'Tiêu đề',
                        nameField: 'title',
                    ),
                    Textarea::make('excerpt')
                        ->label('Tóm tắt')
                        ->helperText('1–3 câu trả lời thẳng nội dung chính, hiện ở danh sách tin.')
                        ->rows(3)
                        ->maxLength(500),
                    RichEditor::make('content')
                        ->label('Nội dung')
                        ->helperText('Nên dùng tiêu đề H2/H3 dạng câu hỏi; bảng thông số dùng bảng thật.')
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'link'],
                            ['h2', 'h3'],
                            ['bulletList', 'orderedList', 'blockquote'],
                            ['table'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachments(false),
                    Bilingual::seo(withOgImage: false),
                    Bilingual::publishedToggle($locale),
                ]),
            ]);
    }

    /** Sản phẩm liên quan (liên kết nội bộ), tìm theo mã hoặc tên Việt/Anh. */
    public static function relatedProducts(): Select
    {
        return Select::make('products')
            ->label('Sản phẩm liên quan')
            ->helperText('Hiện cuối bài viết để dẫn khách sang trang sản phẩm. Gõ mã hoặc tên để tìm.')
            ->multiple()
            ->relationship('products', 'code', modifyQueryUsing: fn ($query) => $query->with('translations'))
            ->getOptionLabelFromRecordUsing(fn (Product $record): string => self::productLabel($record))
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => Product::query()
                ->with('translations')
                ->where(fn ($query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhereTranslationLike('name', "%{$search}%"))
                ->orderBy('sort_order')
                ->limit(50)
                ->get()
                ->mapWithKeys(fn (Product $product): array => [$product->getKey() => self::productLabel($product)])
                ->all());
    }

    private static function productLabel(Product $product): string
    {
        return $product->code.' — '.($product->translate('vi')?->name ?? '');
    }
}
