<?php

namespace App\Filament\Resources\NewsCategories\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\NewsCategories\NewsCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsCategory extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = NewsCategoryResource::class;
}
