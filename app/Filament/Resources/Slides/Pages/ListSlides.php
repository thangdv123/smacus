<?php

namespace App\Filament\Resources\Slides\Pages;

use App\Filament\Resources\Slides\SlideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSlides extends ListRecords
{
    protected static string $resource = SlideResource::class;

    public function getSubheading(): ?string
    {
        return 'Ảnh lớn chạy tự động đầu trang chủ (6 giây / slide). Kéo thả để đổi thứ tự; tắt "Hiện" để ẩn tạm.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Thêm slide')];
    }
}
