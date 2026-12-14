<?php

namespace App\Filament\Concerns;

use App\Filament\Support\Bilingual;
use App\Models\Redirect;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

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

        Redirect::$autoCreated = [];

        $record->fill($data);
        Bilingual::fill($record, $translations);
        $record->save();

        return $record;
    }

    /** Module 14: báo cho người sửa biết đã tự tạo redirect 301 vì đổi slug. */
    protected function notifyAutoRedirects(): void
    {
        if (Redirect::$autoCreated === []) {
            return;
        }

        $lines = collect(Redirect::$autoCreated)
            ->map(fn (Redirect $r): string => e($r->old_url).' → '.e($r->new_url))
            ->implode('<br>');

        Redirect::$autoCreated = [];

        Notification::make()
            ->title('Đã tự tạo redirect 301')
            ->body(new HtmlString($lines.'<br><small>Xem ở Hệ thống → Redirect.</small>'))
            ->info()
            ->persistent()
            ->send();
    }

    protected function afterCreate(): void
    {
        Bilingual::warnIfMissingTranslation($this->getRecord());
    }

    protected function afterSave(): void
    {
        $this->notifyAutoRedirects();
        Bilingual::warnIfMissingTranslation($this->getRecord());
    }
}
