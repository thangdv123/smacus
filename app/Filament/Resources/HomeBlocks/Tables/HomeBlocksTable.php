<?php

namespace App\Filament\Resources\HomeBlocks\Tables;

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

class HomeBlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'media']))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                ImageColumn::make('image')
                    ->label('Ảnh')
                    ->state(fn (HomeBlock $record): ?string => $record->media?->url('thumb'))
                    ->square()
                    ->defaultImageUrl(null),
                TextColumn::make('title')
                    ->label('Tiêu đề / tên')
                    ->state(fn (HomeBlock $record): string => $record->translate('vi', false)?->title ?? '')
                    ->description(fn (HomeBlock $record): ?string => $record->translate('vi', false)?->subtitle)
                    ->weight('medium')
                    ->wrap(),
                TextColumn::make('content')
                    ->label('Nội dung')
                    ->state(fn (HomeBlock $record): ?string => $record->translate('vi', false)?->content)
                    ->limit(90)
                    ->wrap()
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
