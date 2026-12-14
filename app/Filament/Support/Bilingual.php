<?php

namespace App\Filament\Support;

use App\Filament\Forms\Components\MediaPicker;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/**
 * Khung song ngữ dùng chung cho mọi Resource dùng astrotomic/laravel-translatable.
 *
 * Dữ liệu form: data.translations.{locale}.{field}
 * - Bản 'vi' bắt buộc; bản 'en' tùy chọn (chỉ bắt buộc tên/slug khi đã nhập gì đó).
 * - Bản tùy chọn để trống hoàn toàn thì không lưu (đã có thì xóa).
 *
 * Dùng cùng trait App\Filament\Concerns\HasBilingualForm trên trang Create/Edit.
 */
final class Bilingual
{
    public const LOCALES = ['vi' => 'Tiếng Việt', 'en' => 'English'];

    /** Ngôn ngữ bắt buộc phải có bản dịch. */
    public const REQUIRED_LOCALE = 'vi';

    public const STATE_KEY = 'translations';

    /**
     * Tabs "Tiếng Việt" / "English". $fields nhận $locale và trả về mảng component.
     *
     * @param  Closure(string $locale): array  $fields
     */
    public static function tabs(Closure $fields): Tabs
    {
        return Tabs::make('Bản dịch')
            ->tabs(collect(self::LOCALES)
                ->map(fn (string $label, string $locale): Tab => Tab::make($label)
                    ->schema([
                        Group::make($fields($locale))
                            ->statePath(self::STATE_KEY.'.'.$locale),
                    ]))
                ->values()
                ->all())
            ->columnSpanFull();
    }

    /**
     * Ô "Tên" + ô "Slug": slug tự sinh khi gõ tên (chỉ khi slug còn trống), sửa được,
     * duy nhất trong cùng ngôn ngữ.
     *
     * @param  string  $translationTable  vd: product_category_translations
     * @param  string  $foreignKey  vd: product_category_id
     * @param  list<string>  $otherFields  các trường dịch khác (để biết bản tùy chọn đã được nhập)
     * @return array<\Filament\Schemas\Components\Component>
     */
    public static function nameAndSlug(
        string $locale,
        string $translationTable,
        string $foreignKey,
        array $otherFields = [],
        string $nameLabel = 'Tên',
        string $nameField = 'name',
    ): array {
        $required = self::requiredWhenFilled($locale, [$nameField, 'slug', ...$otherFields]);
        $localeLabel = self::LOCALES[$locale];

        return [
            TextInput::make($nameField)
                ->label($nameLabel)
                ->required($required)
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                    if (blank($get('slug')) && filled($state)) {
                        $set('slug', Str::slug($state));
                    }
                }),

            self::uniqueInLocale(
                TextInput::make('slug')
                    ->label('Slug (đường dẫn)')
                    ->helperText('Tự sinh từ tên khi còn trống, có thể sửa. Chỉ gồm chữ thường không dấu, số và dấu gạch ngang. Đổi slug của bản đã xuất bản sẽ tự tạo redirect 301 từ đường dẫn cũ.')
                    ->required($required)
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if (filled($state) && $state !== Str::slug($state)) {
                            $set('slug', Str::slug($state));
                        }
                    })
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                locale: $locale,
                translationTable: $translationTable,
                column: 'slug',
                foreignKey: $foreignKey,
                message: "Slug này đã được dùng ở một mục khác (bản {$localeLabel}), kể cả mục trong thùng rác.",
                otherMessages: ['regex' => 'Slug chỉ gồm chữ thường không dấu, số và dấu gạch ngang (vd: tam-op-nano).'],
            ),
        ];
    }

    /**
     * Giá trị không được trùng với bản ghi khác trong cùng ngôn ngữ (vd: slug, tên thuộc tính).
     * Bỏ qua bản ghi đang sửa theo khóa ngoại của bảng dịch.
     *
     * @param  array<string, string>  $otherMessages  câu báo lỗi khác của ô này (validationMessages() ghi đè, nên gộp ở đây)
     */
    public static function uniqueInLocale(
        TextInput $input,
        string $locale,
        string $translationTable,
        string $column,
        string $foreignKey,
        string $message,
        array $otherMessages = [],
    ): TextInput {
        return $input
            ->unique(
                table: $translationTable,
                column: $column,
                // Không dùng ignoreRecord mặc định (nó bỏ qua theo id của bảng chính, sai bảng).
                ignoreRecord: false,
                modifyRuleUsing: fn (Unique $rule, ?Model $record): Unique => $rule
                    ->where('locale', $locale)
                    ->when(
                        $record?->exists,
                        fn (Unique $rule): Unique => $rule->ignore($record->getKey(), $foreignKey),
                    ),
            )
            ->validationMessages([...$otherMessages, 'unique' => $message]);
    }

    /**
     * Nhóm trường SEO dịch: seo_title, seo_description, og_image_id (chọn từ thư viện media).
     */
    /**
     * @param  bool  $withOgImage  false khi ảnh OG dùng chung 2 ngôn ngữ (đặt ngoài tab bằng ogImage()).
     */
    public static function seo(bool $withOgImage = true): Fieldset
    {
        return Fieldset::make('SEO')
            ->columns(1)
            ->schema(array_values(array_filter([
                TextInput::make('seo_title')
                    ->label('Tiêu đề SEO')
                    ->helperText('Để trống sẽ dùng tên.')
                    ->maxLength(255),
                Textarea::make('seo_description')
                    ->label('Mô tả SEO')
                    ->rows(2)
                    ->maxLength(500),
                $withOgImage ? self::ogImage() : null,
            ])));
    }

    public static function ogImage(?string $helperText = null): MediaPicker
    {
        return MediaPicker::make('og_image_id')
            ->label('Ảnh chia sẻ mạng xã hội (OG image)')
            ->helperText($helperText ?? 'Nên dùng ảnh ngang, tối thiểu 1200 × 630 px.');
    }

    public static function publishedToggle(string $locale): Toggle
    {
        return Toggle::make('is_published')
            ->label('Xuất bản bản '.self::LOCALES[$locale])
            ->default(false);
    }

    /**
     * Bản bắt buộc: luôn required. Bản tùy chọn: required khi đã nhập bất kỳ trường nào.
     *
     * @param  list<string>  $fields
     */
    public static function requiredWhenFilled(string $locale, array $fields): Closure
    {
        return fn (Get $get): bool => $locale === self::REQUIRED_LOCALE
            || collect($fields)->contains(fn (string $field): bool => self::isFilled($get($field)));
    }

    // ------------------------------------------------------------------
    // Load / lưu bản dịch (gọi từ trait HasBilingualForm)
    // ------------------------------------------------------------------

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function extract(Model $record): array
    {
        $data = [];

        foreach (array_keys(self::LOCALES) as $locale) {
            $translation = $record->getTranslation($locale, false);
            $data[$locale] = $translation
                ? Arr::only($translation->attributesToArray(), $record->translatedAttributes)
                : [];
        }

        return $data;
    }

    /**
     * Xóa bản dịch của một ngôn ngữ mà KHÔNG nạp lại quan hệ translations
     * (deleteTranslations() của Astrotomic nạp lại, làm mất thay đổi chưa lưu ở ngôn ngữ khác).
     */
    public static function forgetTranslation(Model $record, string $locale): void
    {
        if (! $record->exists) {
            $record->setRelation('translations', $record->translations->reject(fn (Model $t): bool => $t->getAttribute('locale') === $locale)->values());

            return;
        }

        $record->translations()->where('locale', $locale)->delete();
        $record->setRelation('translations', $record->translations->reject(fn (Model $t): bool => $t->getAttribute('locale') === $locale)->values());
    }

    /**
     * Gán bản dịch vào model (chưa save). Bản tùy chọn để trống thì xóa / bỏ qua.
     *
     * @param  array<string, array<string, mixed>>  $translations
     */
    public static function fill(Model $record, array $translations): void
    {
        foreach (array_keys(self::LOCALES) as $locale) {
            $values = Arr::only($translations[$locale] ?? [], $record->translatedAttributes);

            if ($locale !== self::REQUIRED_LOCALE && ! collect($values)->contains(fn ($v): bool => self::isFilled($v))) {
                if ($record->hasTranslation($locale)) {
                    self::forgetTranslation($record, $locale);
                }

                continue;
            }

            // Nội dung rỗng của trình soạn thảo ("<p></p>") lưu thành null.
            $values = array_map(fn ($v) => is_string($v) && ! self::isFilled($v) ? null : $v, $values);

            $record->translateOrNew($locale)->fill($values);
        }
    }

    /**
     * Cảnh báo (không chặn) khi một bản đã xuất bản mà bản còn lại chưa có / chưa xuất bản.
     */
    public static function warnIfMissingTranslation(Model $record): void
    {
        if (! in_array('is_published', $record->translatedAttributes, true)) {
            return;
        }

        $record->load('translations');

        foreach (self::LOCALES as $locale => $label) {
            if (! $record->getTranslation($locale, false)?->is_published) {
                continue;
            }

            foreach (self::LOCALES as $otherLocale => $otherLabel) {
                if ($otherLocale === $locale) {
                    continue;
                }

                $other = $record->getTranslation($otherLocale, false);

                if (! $other?->is_published) {
                    Notification::make()
                        ->warning()
                        ->title('Thiếu bản dịch')
                        ->body($other
                            ? "Bản {$label} đã xuất bản nhưng bản {$otherLabel} chưa xuất bản."
                            : "Bản {$label} đã xuất bản nhưng chưa có bản {$otherLabel}.")
                        ->persistent()
                        ->send();
                }
            }
        }
    }

    /**
     * Ô đã được nhập chưa. Nhận biết cả nội dung rỗng của trình soạn thảo
     * (dạng {"type":"doc"} chưa có chữ, hoặc HTML rỗng như "<p></p>").
     */
    private static function isFilled(mixed $value): bool
    {
        if ($value === false || blank($value)) {
            return false;
        }

        if (is_array($value) && ($value['type'] ?? null) === 'doc') {
            return self::richDocHasContent($value);
        }

        if (is_string($value)) {
            $text = trim(html_entity_decode(strip_tags($value)), " \t\n\r\0\x0B\u{00A0}");

            return $text !== '' || preg_match('/<(table|img|iframe|hr)\b/i', $value) === 1;
        }

        return true;
    }

    /** @param  array<string, mixed>  $node */
    private static function richDocHasContent(array $node): bool
    {
        if (filled(trim((string) ($node['text'] ?? '')))) {
            return true;
        }

        if (in_array($node['type'] ?? null, ['table', 'image', 'horizontalRule'], true)) {
            return true;
        }

        foreach ($node['content'] ?? [] as $child) {
            if (is_array($child) && self::richDocHasContent($child)) {
                return true;
            }
        }

        return false;
    }
}
