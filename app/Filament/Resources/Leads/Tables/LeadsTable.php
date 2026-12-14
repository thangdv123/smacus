<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Filament\Resources\Leads\Support\LeadCsvExporter;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignee', 'product.translations'])->withCount('attachments'))
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (Lead $record): ?string => $record->status === LeadStatus::New ? 'bg-warning-50 dark:bg-warning-500/10' : null)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Khách')
                    ->weight('medium')
                    ->description(fn (Lead $record): ?string => $record->company)
                    ->searchable(['name', 'company', 'phone', 'email']),
                TextColumn::make('phone')
                    ->label('SĐT')
                    ->copyable()
                    ->copyMessage('Đã sao chép số điện thoại')
                    ->placeholder('—'),
                TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge(),
                TextColumn::make('locale')
                    ->label('NN')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->sortable(),
                TextColumn::make('assignee.name')
                    ->label('Phụ trách')
                    ->placeholder('Chưa phân công')
                    ->toggleable(),
                TextColumn::make('product_label')
                    ->label('Sản phẩm')
                    ->state(fn (Lead $record): ?string => $record->product?->code ?? $record->product_interest)
                    ->placeholder('—')
                    ->limit(30)
                    ->toggleable(),
                TextColumn::make('attachments_count')
                    ->label('File')
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? (string) $state : '')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quoted_at')
                    ->label('Gửi báo giá lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('locale')
                    ->label('Ngôn ngữ')
                    ->options(['vi' => 'Tiếng Việt', 'en' => 'English'])
                    ->visible(fn (): bool => auth()->user()?->leadLocale() === null),
                SelectFilter::make('type')
                    ->label('Loại')
                    ->options(LeadType::class),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(LeadStatus::class)
                    ->multiple(),
                SelectFilter::make('assigned_to')
                    ->label('Người phụ trách')
                    ->options(fn (): array => ['none' => 'Chưa phân công'] + User::query()->canHandleLocale(auth()->user()?->leadLocale())->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'none' => $query->whereNull('assigned_to'),
                        default => $query->where('assigned_to', $data['value']),
                    }),
                Filter::make('created_at')
                    ->label('Khoảng ngày')
                    ->schema([
                        DatePicker::make('from')->label('Từ ngày')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Đến ngày')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'Từ '.\Illuminate\Support\Carbon::parse($data['from'])->format('d/m/Y');
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Đến '.\Illuminate\Support\Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                self::markQuotedAction(),
                EditAction::make()->label('Xem / sửa'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')
                        ->authorizeIndividualRecords('update')
                        ->label('Đổi trạng thái')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->schema([
                            Select::make('status')->label('Trạng thái mới')->options(LeadStatus::class)->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (Lead $lead) => $lead->update(['status' => $data['status']]));
                            Notification::make()->success()->title('Đã đổi trạng thái '.$records->count().' lead')->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('exportSelected')
                        ->label('Xuất CSV các lead đã chọn')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->action(fn (Collection $records) => LeadCsvExporter::download(Lead::query()->whereKey($records->modelKeys()))),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Nút nhanh "Đánh dấu đã gửi báo giá" (status = quoted, ghi quoted_at). */
    public static function markQuotedAction(): Action
    {
        return Action::make('markQuoted')
            ->label('Đã gửi báo giá')
            ->tooltip('Đánh dấu đã gửi báo giá')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Đánh dấu đã gửi báo giá?')
            ->modalDescription(fn (Lead $record): string => "Lead của {$record->name} sẽ chuyển sang trạng thái \"Đã gửi báo giá\" và ghi lại thời điểm.")
            ->modalSubmitActionLabel('Đánh dấu')
            ->visible(fn (Lead $record): bool => $record->status->canMarkQuoted())
            ->action(function (Lead $record): void {
                $record->markQuoted();
                Notification::make()->success()->title('Đã đánh dấu đã gửi báo giá')->send();
            });
    }
}
