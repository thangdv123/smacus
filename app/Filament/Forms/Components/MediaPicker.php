<?php

namespace App\Filament\Forms\Components;

use App\Models\Media;
use Closure;
use Filament\Forms\Components\Field;

/**
 * Ô chọn file từ thư viện media (mở popup kiểu WordPress).
 *
 * MediaPicker::make('og_image_id')                 // 1 ảnh  -> state: id | null
 * MediaPicker::make('gallery')->multiple()          // nhiều  -> state: [id, id, ...]
 * MediaPicker::make('file_id')->acceptDocuments()   // ảnh + PDF
 */
class MediaPicker extends Field
{
    protected string $view = 'filament.forms.components.media-picker';

    protected bool|Closure $isMultiple = false;

    protected bool|Closure $acceptsDocuments = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(fn (MediaPicker $component): mixed => $component->isMultiple() ? [] : null);

        $this->dehydrateStateUsing(fn (MediaPicker $component, mixed $state): mixed => $component->normalizeIds($state, asArray: $component->isMultiple()));

        // Id phải tồn tại trong thư viện (và là ảnh nếu chỉ nhận ảnh).
        $this->rule(static fn (MediaPicker $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
            $ids = $component->normalizeIds($value, asArray: true);

            if ($ids === []) {
                return;
            }

            $count = Media::query()
                ->whereIn('id', $ids)
                ->when(! $component->acceptsDocuments(), fn ($q) => $q->where('mime_type', 'like', 'image/%'))
                ->count();

            if ($count !== count($ids)) {
                $fail('File đã chọn không hợp lệ hoặc đã bị xóa khỏi thư viện.');
            }
        });
    }

    public function multiple(bool|Closure $condition = true): static
    {
        $this->isMultiple = $condition;

        return $this;
    }

    public function isMultiple(): bool
    {
        return (bool) $this->evaluate($this->isMultiple);
    }

    public function acceptDocuments(bool|Closure $condition = true): static
    {
        $this->acceptsDocuments = $condition;

        return $this;
    }

    public function acceptsDocuments(): bool
    {
        return (bool) $this->evaluate($this->acceptsDocuments);
    }

    /**
     * File đang chọn (giữ đúng thứ tự) để hiển thị xem trước.
     *
     * @return list<array<string, mixed>>
     */
    public function getSelectedItems(): array
    {
        $ids = $this->normalizeIds($this->getState(), asArray: true);

        if ($ids === []) {
            return [];
        }

        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->filter(fn (int $id): bool => $media->has($id))
            ->map(fn (int $id): array => $media[$id]->toPickerItem())
            ->values()
            ->all();
    }

    /**
     * @return ($asArray is true ? list<int> : int|null)
     */
    public function normalizeIds(mixed $state, bool $asArray): array|int|null
    {
        $ids = collect(is_array($state) ? $state : [$state])
            ->filter(fn ($id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return $asArray ? $ids : ($ids[0] ?? null);
    }
}
