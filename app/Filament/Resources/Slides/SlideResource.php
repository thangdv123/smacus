<?php

namespace App\Filament\Resources\Slides;

use App\Enums\HomeBlockType;
use App\Filament\Resources\Slides\Pages\CreateSlide;
use App\Filament\Resources\Slides\Pages\EditSlide;
use App\Filament\Resources\Slides\Pages\ListSlides;
use App\Filament\Resources\Slides\Schemas\SlideForm;
use App\Filament\Resources\Slides\Tables\SlidesTable;
use App\Models\HomeBlock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Slide banner đầu trang chủ — lưu trong bảng home_blocks (type = slide), quản lý riêng cho dễ thay ảnh.
 */
class SlideResource extends Resource
{
    protected static ?string $model = HomeBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Giao diện';

    protected static ?string $navigationLabel = 'Slide banner';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'slide';

    protected static ?string $pluralModelLabel = 'slide banner';

    protected static ?string $slug = 'slide';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', HomeBlockType::Slide);
    }

    public static function form(Schema $schema): Schema
    {
        return SlideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SlidesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSlides::route('/'),
            'create' => CreateSlide::route('/create'),
            'edit' => EditSlide::route('/{record}/edit'),
        ];
    }
}
