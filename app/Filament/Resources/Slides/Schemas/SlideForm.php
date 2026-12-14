<?php

namespace App\Filament\Resources\Slides\Schemas;

use App\Enums\HomeBlockType;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Support\Bilingual;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ảnh & link')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Hidden::make('type')->default(HomeBlockType::Slide->value),
                    MediaPicker::make('media_id')
                        ->label('Ảnh slide')
                        ->helperText('Ảnh ngang, nên rộng từ 1920 px (vd. 1920 × 800). Phần bên trái ảnh sẽ được phủ màu xanh để chữ dễ đọc.')
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('link_url')
                        ->label('Link nút "Xem chi tiết"')
                        ->helperText('Bỏ trống = trang Sản phẩm của từng ngôn ngữ. Nhập đường dẫn bắt đầu bằng / (vd. /vi/danh-muc/tam-op-nano) hoặc https://…')
                        ->regex('#^(/|https?://)#')
                        ->validationMessages(['regex' => 'Đường dẫn phải bắt đầu bằng / hoặc https://'])
                        ->maxLength(500),
                    Toggle::make('is_active')
                        ->label('Hiện trên trang chủ')
                        ->default(true)
                        ->inline(false),
                ]),
            Bilingual::tabs(fn (string $locale): array => [
                TextInput::make('subtitle')
                    ->label('Dòng nhỏ phía trên tiêu đề')
                    ->maxLength(150),
                TextInput::make('title')
                    ->label('Tiêu đề lớn')
                    ->required(Bilingual::requiredWhenFilled($locale, ['title', 'subtitle', 'content']))
                    ->maxLength(150),
                Textarea::make('content')
                    ->label('Mô tả ngắn')
                    ->rows(3)
                    ->maxLength(500)
                    ->helperText($locale === 'en' ? 'Bỏ trống toàn bộ bản English = slide này không hiện ở trang tiếng Anh.' : null),
            ]),
        ]);
    }
}
