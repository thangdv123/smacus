<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestLeads extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Lead mới nhất';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Lead::query()->visibleTo(auth()->user())->with('assignee')->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Lead $record): string => LeadResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Chưa có lead nào')
            ->columns([
                TextColumn::make('created_at')->label('Ngày gửi')->dateTime('d/m/Y H:i'),
                TextColumn::make('name')->label('Khách hàng')->weight('medium')->description(fn (Lead $r): ?string => $r->company),
                TextColumn::make('phone')->label('Điện thoại'),
                TextColumn::make('type')->label('Loại')->badge(),
                TextColumn::make('locale')->label('NN')->badge()->formatStateUsing(fn (string $state): string => strtoupper($state))->color('gray'),
                TextColumn::make('status')->label('Trạng thái')->badge(),
                TextColumn::make('assignee.name')->label('Phụ trách')->placeholder('Chưa phân công'),
            ])
            ->headerActions([
                \Filament\Actions\Action::make('all')
                    ->label('Xem tất cả lead')
                    ->link()
                    ->url(LeadResource::getUrl('index')),
            ]);
    }
}
