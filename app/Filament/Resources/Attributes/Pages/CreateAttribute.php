<?php

namespace App\Filament\Resources\Attributes\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Attributes\AttributeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAttribute extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = AttributeResource::class;
}
