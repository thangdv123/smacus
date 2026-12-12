<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Filament\Forms\Components\MediaPicker;
use App\Models\Document;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Product;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Module 11 — Tài liệu: catalogue / spec sheet theo ngôn ngữ, file PDF từ thư viện media.
 */
class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Tên tài liệu')
                            ->helperText('Hiện trên nút tải và là tên file khi khách tải về.')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('Loại')
                            ->options(Document::TYPES)
                            ->default('catalogue')
                            ->native(false)
                            ->required(),
                        Select::make('locale')
                            ->label('Ngôn ngữ của tài liệu')
                            ->helperText('Tài liệu chỉ hiện ở phiên bản website cùng ngôn ngữ.')
                            ->options(Document::LOCALES)
                            ->default('vi')
                            ->native(false)
                            ->required(),
                        MediaPicker::make('media_id')
                            ->label('File PDF')
                            ->helperText('Chọn hoặc upload PDF trong thư viện media (tối đa 10 MB).')
                            ->acceptDocuments()
                            ->required()
                            ->rule(static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && Media::whereKey($value)->value('mime_type') !== 'application/pdf') {
                                    $fail('Tài liệu phải là file PDF.');
                                }
                            })
                            ->validationMessages(['required' => 'Vui lòng chọn file PDF.'])
                            ->columnSpanFull(),
                        Select::make('product_id')
                            ->label('Sản phẩm (tùy chọn)')
                            ->helperText('Gắn sản phẩm thì tài liệu hiện ở trang sản phẩm đó; để trống là tài liệu chung.')
                            ->placeholder('Tài liệu chung')
                            ->options(fn (): array => Product::query()->with('translations')->orderBy('sort_order')->get()
                                ->mapWithKeys(fn (Product $product): array => [$product->getKey() => Faq::nameOf($product)])
                                ->all())
                            ->searchable()
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->default(fn (): int => (int) Document::max('sort_order') + 1),
                        Toggle::make('is_active')
                            ->label('Cho phép tải')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
