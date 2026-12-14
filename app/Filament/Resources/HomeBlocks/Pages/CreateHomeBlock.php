<?php

namespace App\Filament\Resources\HomeBlocks\Pages;

use App\Enums\HomeBlockType;
use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\HomeBlocks\HomeBlockResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHomeBlock extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = HomeBlockResource::class;

    protected function afterFill(): void
    {
        $type = HomeBlockType::tryFrom((string) request()->query('type'));

        if ($type) {
            $this->data['type'] = $type->value;
        }
    }

    protected function getRedirectUrl(): string
    {
        return HomeBlockResource::getUrl('index', ['tab' => $this->getRecord()->type->value]);
    }
}
