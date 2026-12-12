<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\NewsCategory;
use App\Models\Post;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['translations', 'category.translations', 'coverImage'])->withCount('products'))
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('cover')
                    ->label('Ảnh')
                    ->state(fn (Post $record): ?string => $record->coverImage?->url('thumb'))
                    ->imageSize(48)
                    ->square(),
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->state(fn (Post $record): ?string => $record->translate('vi', false)?->title ?? $record->translate('en', false)?->title)
                    ->description(fn (Post $record): ?string => $record->translate('en', false)?->title)
                    ->weight('medium')
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereTranslationLike('title', "%{$search}%")),
                TextColumn::make('category_name')
                    ->label('Danh mục')
                    ->state(fn (Post $record): ?string => $record->category?->translate('vi')?->name)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('published_at')
                    ->label('Ngày đăng')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                IconColumn::make('published_vi')
                    ->label('Xuất bản VI')
                    ->state(fn (Post $record): bool => (bool) $record->translate('vi', false)?->is_published)
                    ->boolean(),
                IconColumn::make('published_en')
                    ->label('Xuất bản EN')
                    ->state(fn (Post $record): bool => (bool) $record->translate('en', false)?->is_published)
                    ->boolean(),
                TextColumn::make('products_count')
                    ->label('SP liên quan')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('news_category_id')
                    ->label('Danh mục')
                    ->options(fn (): array => NewsCategory::treeOptions())
                    ->searchable()
                    // Chọn danh mục cha thì hiện cả bài của danh mục con.
                    ->query(function (Builder $query, array $data): Builder {
                        $category = filled($data['value'] ?? null) ? NewsCategory::withTrashed()->find($data['value']) : null;

                        return $category
                            ? $query->whereIn('news_category_id', [$category->getKey(), ...$category->descendantIds()])
                            : $query;
                    }),
                SelectFilter::make('publish_status')
                    ->label('Xuất bản')
                    ->options([
                        'vi' => 'Đã xuất bản bản Tiếng Việt',
                        'en' => 'Đã xuất bản bản English',
                        'missing_en' => 'Thiếu / chưa xuất bản bản English',
                        'draft' => 'Chưa xuất bản bản nào',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'vi' => $query->whereTranslation('is_published', true, 'vi'),
                        'en' => $query->whereTranslation('is_published', true, 'en'),
                        'missing_en' => $query->whereDoesntHave('translations', fn (Builder $q) => $q->where('locale', 'en')->where('is_published', true)),
                        'draft' => $query->whereDoesntHave('translations', fn (Builder $q) => $q->where('is_published', true)),
                        default => $query,
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
