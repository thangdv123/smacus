<?php

namespace App\Filament\Concerns;

use App\Filament\Support\Bilingual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Dùng trên trang CreateRecord / EditRecord của Resource có bản dịch Astrotomic.
 * Form phải đặt các trường dịch trong Bilingual::tabs() (state: translations.{locale}.*).
 */
trait HasBilingualForm
{
    /** EditRecord: nạp bản dịch vào form. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data[Bilingual::STATE_KEY] = Bilingual::extract($this->getRecord());

        return $data;
    }

    /** CreateRecord */
    protected function handleRecordCreation(array $data): Model
    {
        $translations = Arr::pull($data, Bilingual::STATE_KEY, []);

        $record = new ($this->getModel())($data);
        Bilingual::fill($record, $translations);
        $record->save();

        return $record;
    }

    /** EditRecord */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $translations = Arr::pull($data, Bilingual::STATE_KEY, []);

        $record->fill($data);
        Bilingual::fill($record, $translations);
        $record->save();

        return $record;
    }

    protected function afterCreate(): void
    {
        Bilingual::warnIfMissingTranslation($this->getRecord());
    }

    protected function afterSave(): void
    {
        Bilingual::warnIfMissingTranslation($this->getRecord());
    }
}
