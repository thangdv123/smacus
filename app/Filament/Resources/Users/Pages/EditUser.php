<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /** Chặn tự đổi vai trò / tự khóa chính mình kể cả khi gửi dữ liệu giả. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->getRecord()->is(auth()->user())) {
            unset($data['role'], $data['is_active']);
        }

        return $data;
    }
}
