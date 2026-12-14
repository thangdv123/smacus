<?php

namespace App\Filament\Resources\Slides\Tables;

use App\Models\HomeBlock;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SlidesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'media']))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->emptyStateHeading('Chưa có slide')
            ->emptyStateDescription('Chưa có slide nào thì trang chủ dùng "Banner đầu trang" ở mục Giao diện → Banner.')
            ->columns([
                ImageColumn::make('image')
                    ->label('Ảnh')
                    ->state(fn (HomeBlock $record): ?string => $record->media?->url('thumb'))
                    ->imageWidth(160)
                    ->imageHeight(90),
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->state(fn (HomeBlock $record): string => $record->translate('vi', false)?->title ?? '')
                    ->description(fn (HomeBlock $record): ?string => $record->translate('vi', false)?->subtitle)
                    ->weight('medium')
                    ->wrap(),
                TextColumn::make('link_url')
                    ->label('Link nút')
                    ->placeholder('Trang Sản phẩm')
                    ->color('gray'),
                IconColumn::make('has_en')
                    ->label('EN')
                    ->state(fn (HomeBlock $record): bool => $record->hasTranslation('en'))
                    ->boolean()
                    ->alignCenter(),
                ToggleColumn::make('is_active')->label('Hiện'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
