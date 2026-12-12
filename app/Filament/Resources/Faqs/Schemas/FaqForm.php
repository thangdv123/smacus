<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Module 10 — FAQ. Dùng cho trang FAQ (có chọn "Gắn vào") và khu FAQ trong trang sửa
 * sản phẩm / danh mục / trang (gắn sẵn, không cần chọn).
 */
class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components(withTarget: true));
    }

    /**
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function components(bool $withTarget): array
    {
        return [
            Section::make($withTarget ? 'Gắn vào' : null)
                ->columns($withTarget ? 4 : 2)
                ->columnSpanFull()
                ->schema([
                    ...($withTarget ? self::targetFields() : []),
                    TextInput::make('sort_order')
                        ->label('Thứ tự')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->required()
                        ->default(fn (): int => (int) Faq::max('sort_order') + 1),
                    Toggle::make('is_active')
                        ->label('Đang hoạt động')
                        ->default(true)
                        ->inline(false),
                ]),

            Bilingual::tabs(fn (string $locale): array => [
                TextInput::make('question')
                    ->label('Câu hỏi')
                    ->required(Bilingual::requiredWhenFilled($locale, ['question', 'answer', 'is_published']))
                    ->maxLength(500)
                    ->placeholder($locale === 'vi' ? 'vd: Tấm ốp có chịu nước không?' : 'e.g. Is the panel waterproof?'),
                Textarea::make('answer')
                    ->label('Trả lời')
                    ->helperText('Câu đầu nên trả lời thẳng (có / không / con số thật), rồi mới giải thích.')
                    ->required(Bilingual::requiredWhenFilled($locale, ['question', 'answer', 'is_published']))
                    ->rows(5),
                Bilingual::publishedToggle($locale),
            ]),
        ];
    }

    /**
     * @return list<\Filament\Schemas\Components\Component>
     */
    private static function targetFields(): array
    {
        return [
            Select::make('faqable_type')
                ->label('Loại')
                ->placeholder('FAQ chung (không gắn)')
                ->options(Faq::TARGET_TYPES)
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('faqable_id', null)),
            Select::make('faqable_id')
                ->label(fn (Get $get): string => Faq::TARGET_TYPES[$get('faqable_type')] ?? 'Đối tượng')
                ->placeholder(fn (Get $get): string => $get('faqable_type') ? 'Chọn…' : 'Chọn loại trước')
                ->options(fn (Get $get): array => self::targetOptions($get('faqable_type')))
                ->searchable()
                ->disabled(fn (Get $get): bool => blank($get('faqable_type')))
                ->required(fn (Get $get): bool => filled($get('faqable_type')))
                ->validationMessages(['required' => 'Vui lòng chọn mục để gắn FAQ.']),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function targetOptions(?string $type): array
    {
        return match ($type) {
            'page' => Page::query()->with('translations')->orderByRaw('`key` IS NULL')->orderBy('id')->get()
                ->mapWithKeys(fn (Page $page): array => [$page->getKey() => Faq::nameOf($page)])->all(),
            'product' => Product::query()->with('translations')->orderBy('sort_order')->get()
                ->mapWithKeys(fn (Product $product): array => [$product->getKey() => Faq::nameOf($product)])->all(),
            'product_category' => ProductCategory::treeOptions(),
            default => [],
        };
    }


    /**
     * FAQ chung thì bỏ id đã gắn (ô chọn bị khóa nên không gửi giá trị lên).
     */
    public static function normalizeTarget(array $data): array
    {
        $type = $data['faqable_type'] ?? null;

        $data['faqable_type'] = filled($type) ? $type : null;
        $data['faqable_id'] = filled($type) ? ($data['faqable_id'] ?? null) : null;

        return $data;
    }
}
