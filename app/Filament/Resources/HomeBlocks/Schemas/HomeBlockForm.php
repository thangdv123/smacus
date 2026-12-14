<?php

namespace App\Filament\Resources\HomeBlocks\Schemas;

use App\Enums\HomeBlockType;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Support\Bilingual;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class HomeBlockForm
{
    private static function type(mixed $state): ?HomeBlockType
    {
        return $state instanceof HomeBlockType ? $state : HomeBlockType::tryFrom((string) $state);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Radio::make('type')
                        ->label('Khu trên trang chủ')
                        ->options(collect(HomeBlockType::blockCases())->mapWithKeys(fn (HomeBlockType $t) => [$t->value => $t->getLabel()])->all())
                        ->descriptions(collect(HomeBlockType::blockCases())->mapWithKeys(fn (HomeBlockType $t) => [$t->value => $t->getDescription()])->all())
                        ->default(HomeBlockType::Step->value)
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                    MediaPicker::make('media_id')
                        ->label(fn (Get $get): string => match (self::type($get('type'))) {
                            HomeBlockType::Testimonial => 'Ảnh khách hàng (vuông)',
                            HomeBlockType::Partner => 'Logo đối tác',
                            HomeBlockType::Slide => 'Ảnh banner (ngang, nên từ 1920×800)',
                            default => 'Ảnh minh họa (không bắt buộc)',
                        })
                        ->required(fn (Get $get): bool => in_array(self::type($get('type')), [HomeBlockType::Partner, HomeBlockType::Slide], true)),
                    Select::make('icon')
                        ->label('Hoặc dùng icon có sẵn')
                        ->helperText('Dùng khi không chọn ảnh.')
                        ->options(HomeBlockType::icons())
                        ->visible(fn (Get $get): bool => (bool) self::type($get('type'))?->usesIcon()),
                    TextInput::make('link_url')
                        ->label(fn (Get $get): string => self::type($get('type')) === HomeBlockType::Slide ? 'Link nút "Xem chi tiết"' : 'Website đối tác')
                        ->helperText(fn (Get $get): ?string => self::type($get('type')) === HomeBlockType::Slide
                            ? 'Bỏ trống = trang Sản phẩm của từng ngôn ngữ. Nhập đường dẫn bắt đầu bằng / (vd. /vi/danh-muc/tam-op-nano) hoặc https://…'
                            : null)
                        // Đối tác: URL đầy đủ; slide: cho phép đường dẫn nội bộ "/…".
                        ->rule(fn (Get $get): string => self::type($get('type')) === HomeBlockType::Slide ? 'regex:#^(/|https?://)#' : 'url')
                        ->maxLength(500)
                        ->visible(fn (Get $get): bool => in_array(self::type($get('type')), [HomeBlockType::Partner, HomeBlockType::Slide], true)),
                    Toggle::make('is_active')
                        ->label('Hiện trên trang chủ')
                        ->default(true)
                        ->inline(false),
                ]),
            Bilingual::tabs(fn (string $locale): array => [
                TextInput::make('title')
                    ->label(fn (Get $get): string => self::type($get('../../type'))?->titleLabel() ?? 'Tiêu đề')
                    ->required(Bilingual::requiredWhenFilled($locale, ['title', 'subtitle', 'content']))
                    ->maxLength(150),
                TextInput::make('subtitle')
                    ->label(fn (Get $get): string => self::type($get('../../type')) === HomeBlockType::Slide ? 'Dòng nhỏ phía trên tiêu đề' : 'Chức vụ / công ty / khu vực')
                    ->maxLength(150)
                    ->visible(fn (Get $get): bool => in_array(self::type($get('../../type')), [HomeBlockType::Testimonial, HomeBlockType::Slide], true)),
                Textarea::make('content')
                    ->label(fn (Get $get): string => self::type($get('../../type')) === HomeBlockType::Testimonial ? 'Nội dung nhận xét' : 'Mô tả ngắn')
                    ->rows(3)
                    ->maxLength(1000)
                    ->visible(fn (Get $get): bool => self::type($get('../../type')) !== HomeBlockType::Partner)
                    ->helperText($locale === 'en' ? 'Bỏ trống toàn bộ bản English = mục này không hiện ở trang tiếng Anh.' : null),
            ]),
        ]);
    }
}
