<?php

namespace App\Filament\Resources\HomeBlocks\Pages;

use App\Enums\HomeBlockType;
use App\Filament\Resources\HomeBlocks\HomeBlockResource;
use App\Models\HomeBlock;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHomeBlocks extends ListRecords
{
    protected static string $resource = HomeBlockResource::class;

    public function getSubheading(): ?string
    {
        return 'Khu nào không có mục đang bật thì tự ẩn trên trang chủ. Kéo thả để sắp xếp trong từng tab.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                // Thêm mới đúng loại của tab đang mở.
                ->url(fn (): string => HomeBlockResource::getUrl('create', ['type' => $this->activeTab ?: HomeBlockType::Step->value])),
        ];
    }

    public function getTabs(): array
    {
        $counts = HomeBlock::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');

        return collect(HomeBlockType::blockCases())->mapWithKeys(fn (HomeBlockType $type): array => [
            $type->value => Tab::make($type->getLabel())
                ->badge((int) ($counts[$type->value] ?? 0))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', $type)),
        ])->all();
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return HomeBlockType::Step->value;
    }
}
