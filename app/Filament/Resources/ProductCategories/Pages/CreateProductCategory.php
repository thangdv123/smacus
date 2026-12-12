<?php

namespace App\Filament\Resources\ProductCategories\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\ProductCategories\ProductCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProductCategory extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = ProductCategoryResource::class;
}
