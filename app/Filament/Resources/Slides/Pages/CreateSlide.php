<?php

namespace App\Filament\Resources\Slides\Pages;

use App\Filament\Concerns\HasBilingualForm;
use App\Filament\Resources\Slides\SlideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSlide extends CreateRecord
{
    use HasBilingualForm;

    protected static string $resource = SlideResource::class;

    protected function getRedirectUrl(): string
    {
        return SlideResource::getUrl('index');
    }
}
