<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Forms\Components\ProductGallery;
use App\Filament\Support\Bilingual;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;

/**
 * Form sản phẩm: Thông tin chung (Module 4) + Gallery (Module 5) + Thuộc tính (Module 6).
 */
class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('product_category_id')
                            ->label('Danh mục')
                            ->options(fn (): array => ProductCategory::treeOptions())
                            ->searchable()
                            ->required()
                            ->validationMessages(['required' => 'Vui lòng chọn danh mục.']),
                        TextInput::make('code')
                            ->label('Mã sản phẩm')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Mã sản phẩm này đã có (kể cả sản phẩm trong thùng rác).'])
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->default(fn (): int => (int) Product::withTrashed()->max('sort_order') + 1),
                        Toggle::make('is_featured')
                            ->label('Sản phẩm nổi bật')
                            ->default(false)
                            ->inline(false),
                        Toggle::make('is_active')
                            ->label('Đang hoạt động')
                            ->helperText('Tắt là ẩn sản phẩm ở cả hai ngôn ngữ.')
                            ->default(true)
                            ->inline(false),
                        Bilingual::ogImage('Dùng chung cho bản Tiếng Việt và English. Nên dùng ảnh ngang, tối thiểu 1200 × 630 px. Để trống sẽ dùng ảnh đại diện trong Gallery.')
                            ->columnSpanFull(),
                    ]),

                Bilingual::tabs(fn (string $locale): array => [
                    ...Bilingual::nameAndSlug(
                        locale: $locale,
                        translationTable: 'product_translations',
                        foreignKey: 'product_id',
                        otherFields: ['short_description', 'description', 'seo_title', 'seo_description', 'is_published'],
                        nameLabel: 'Tên sản phẩm',
                    ),
                    Textarea::make('short_description')
                        ->label('Mô tả ngắn')
                        ->helperText('1–3 câu, hiện ở danh sách sản phẩm và đầu trang chi tiết.')
                        ->rows(3)
                        ->maxLength(500),
                    RichEditor::make('description')
                        ->label('Mô tả chi tiết')
                        ->helperText('Có thể chèn bảng thông số. Ảnh sản phẩm thêm ở phần Gallery.')
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'link'],
                            ['h2', 'h3'],
                            ['bulletList', 'orderedList', 'blockquote'],
                            ['table'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachments(false),
                    Bilingual::seo(withOgImage: false),
                    Bilingual::publishedToggle($locale),
                ]),

                Section::make('Gallery')
                    ->description('Ảnh lấy từ thư viện media. Ảnh đại diện hiện ở danh sách sản phẩm; alt để trống sẽ dùng alt của ảnh trong thư viện.')
                    ->columnSpanFull()
                    ->schema([
                        ProductGallery::make('gallery')
                            ->hiddenLabel(),
                    ]),

                Section::make('Thuộc tính')
                    ->description('Vd: Chất liệu = Nhựa PVC, Size = 18mm. Giá trị tiếng Anh để trống thì trang tiếng Anh hiển thị giá trị tiếng Việt.')
                    ->columnSpanFull()
                    ->schema([
                        self::attributesRepeater(),
                    ]),
            ]);
    }

    public static function attributesRepeater(): Repeater
    {
        return Repeater::make('attributeValues')
            ->hiddenLabel()
            ->relationship('attributeValues', modifyQueryUsing: fn ($query) => $query->with('translations'))
            ->orderColumn('sort_order')
            ->reorderable()
            ->defaultItems(0)
            ->addActionLabel('Thêm thuộc tính')
            ->table([
                TableColumn::make('Thuộc tính')->markAsRequired(),
                TableColumn::make('Giá trị (Tiếng Việt)')->markAsRequired(),
                TableColumn::make('Giá trị (English)'),
            ])
            ->schema([
                self::attributeSelect(),
                TextInput::make('value_vi')
                    ->hiddenLabel()
                    ->required()
                    ->maxLength(255)
                    ->placeholder('vd: 18mm')
                    ->validationMessages(['required' => 'Vui lòng nhập giá trị tiếng Việt.']),
                TextInput::make('value_en')
                    ->hiddenLabel()
                    ->maxLength(255)
                    ->placeholder('Trống: dùng giá trị tiếng Việt'),
            ])
            // Nạp cả 2 bản dịch (mặc định Filament chỉ lấy bản dịch của ngôn ngữ hiện tại).
            ->mutateRelationshipDataBeforeFillUsing(function (array $data): array {
                $record = ProductAttributeValue::with('translations')->find($data['id'] ?? null);

                return [
                    'attribute_id' => $data['attribute_id'] ?? null,
                    'value_vi' => $record?->translate('vi', false)?->value,
                    'value_en' => $record?->translate('en', false)?->value,
                ];
            })
            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::attributeValueData($data))
            ->mutateRelationshipDataBeforeSaveUsing(function (array $data, ProductAttributeValue $record): array {
                if (blank($data['value_en'] ?? null) && $record->hasTranslation('en')) {
                    Bilingual::forgetTranslation($record, 'en');
                }

                return self::attributeValueData($data);
            });
    }

    /**
     * Dữ liệu lưu cho một dòng thuộc tính: cột chính + bản dịch theo ngôn ngữ (Astrotomic).
     *
     * @return array<string, mixed>
     */
    protected static function attributeValueData(array $data): array
    {
        $result = [
            'attribute_id' => $data['attribute_id'],
            'vi' => ['value' => trim((string) $data['value_vi'])],
        ];

        if (array_key_exists('sort_order', $data)) {
            $result['sort_order'] = $data['sort_order'];
        }

        if (filled($data['value_en'] ?? null)) {
            $result['en'] = ['value' => trim((string) $data['value_en'])];
        }

        return $result;
    }

    protected static function attributeSelect(): Select
    {
        return Select::make('attribute_id')
            ->hiddenLabel()
            ->placeholder('Chọn thuộc tính')
            ->required()
            ->searchable()
            ->live()
            ->distinct()
            // Thuộc tính đã chọn ở dòng khác thì không hiện lại.
            ->options(function (Select $component): array {
                $current = $component->getState();
                $taken = collect($component->getParentRepeater()?->getRawState() ?? [])
                    ->pluck('attribute_id')
                    ->filter()
                    ->map(fn ($id): int => (int) $id)
                    ->reject(fn (int $id): bool => $id === (int) $current)
                    ->all();

                return Attribute::query()
                    ->with('translations')
                    ->whereNotIn('id', $taken)
                    ->orderBy('sort_order')
                    ->get()
                    ->mapWithKeys(fn (Attribute $attribute): array => [$attribute->getKey() => self::attributeLabel($attribute)])
                    ->all();
            })
            ->validationMessages([
                'required' => 'Vui lòng chọn thuộc tính.',
                'distinct' => 'Thuộc tính này đã có ở dòng khác.',
            ])
            ->createOptionModalHeading('Tạo thuộc tính mới')
            ->createOptionForm([
                self::newAttributeNameInput('vi'),
                self::newAttributeNameInput('en'),
            ])
            ->createOptionUsing(function (array $data): int {
                return DB::transaction(function () use ($data): int {
                    $attribute = new Attribute(['sort_order' => (int) Attribute::max('sort_order') + 1]);

                    foreach (array_keys(Bilingual::LOCALES) as $locale) {
                        if (filled($data["name_{$locale}"] ?? null)) {
                            $attribute->translateOrNew($locale)->name = trim($data["name_{$locale}"]);
                        }
                    }

                    $attribute->save();

                    return $attribute->getKey();
                });
            });
    }

    protected static function newAttributeNameInput(string $locale): TextInput
    {
        $label = Bilingual::LOCALES[$locale];

        return TextInput::make("name_{$locale}")
            ->label("Tên thuộc tính ({$label})")
            ->required($locale === Bilingual::REQUIRED_LOCALE)
            ->maxLength(100)
            ->placeholder($locale === 'vi' ? 'vd: Chất liệu' : 'e.g. Material')
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
            ->unique(
                table: 'attribute_translations',
                column: 'name',
                ignoreRecord: false,
                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('locale', $locale),
            )
            ->validationMessages([
                'required' => 'Vui lòng nhập tên thuộc tính.',
                'unique' => "Đã có thuộc tính tên này (bản {$label}). Hãy chọn nó trong danh sách.",
            ]);
    }

    public static function attributeLabel(Attribute $attribute): string
    {
        $vi = $attribute->translate('vi', false)?->name ?? ('#'.$attribute->getKey());
        $en = $attribute->translate('en', false)?->name;

        return $en ? "{$vi} / {$en}" : $vi;
    }
}
