<?php

namespace App\Filament\Forms\Components;

use App\Filament\Support\Bilingual;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductImage;
use Closure;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\DB;

/**
 * Gallery sản phẩm: chọn nhiều ảnh từ thư viện media, kéo-thả sắp xếp,
 * chọn ảnh đại diện, alt Việt/Anh riêng cho từng ảnh.
 *
 * State: [['media_id' => 5, 'is_cover' => true, 'alt' => ['vi' => '...', 'en' => '...']], ...]
 * Lưu vào bảng product_images (+ product_image_translations).
 */
class ProductGallery extends Field
{
    protected string $view = 'filament.forms.components.product-gallery';

    public const ALT_MAX = 255;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        // Không đưa vào $data của form chính; tự lưu qua saveRelationshipsUsing.
        $this->dehydrated(false);

        $this->loadStateFromRelationshipsUsing(static function (ProductGallery $component, Product $record): void {
            $component->state(
                $record->images()
                    ->with('translations')
                    ->get()
                    ->map(fn (ProductImage $image): array => [
                        'media_id' => $image->media_id,
                        'is_cover' => $image->is_cover,
                        'alt' => collect(array_keys(Bilingual::LOCALES))
                            ->mapWithKeys(fn (string $locale): array => [$locale => (string) $image->translate($locale, false)?->alt])
                            ->all(),
                    ])
                    ->all()
            );
        });

        $this->saveRelationshipsUsing(static function (ProductGallery $component, Product $record): void {
            $component->saveImages($record, $component->normalizeState($component->getState()));
        });

        $this->rule(static fn (ProductGallery $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
            $items = $component->normalizeState($value);
            $ids = array_column($items, 'media_id');

            if ($ids !== [] && Media::query()->whereIn('id', $ids)->where('mime_type', 'like', 'image/%')->count() !== count($ids)) {
                $fail('Có ảnh không hợp lệ hoặc đã bị xóa khỏi thư viện. Hãy bỏ ảnh đó rồi lưu lại.');

                return;
            }

            foreach ($items as $item) {
                foreach ($item['alt'] as $alt) {
                    if (mb_strlen((string) $alt) > self::ALT_MAX) {
                        $fail('Alt ảnh tối đa '.self::ALT_MAX.' ký tự.');

                        return;
                    }
                }
            }
        });
    }

    /**
     * Làm sạch state: bỏ id lỗi/trùng, đảm bảo đúng 1 ảnh đại diện (mặc định ảnh đầu).
     *
     * @return list<array{media_id: int, is_cover: bool, alt: array<string, string|null>}>
     */
    public function normalizeState(mixed $state): array
    {
        $items = [];
        $seen = [];

        foreach (is_array($state) ? $state : [] as $item) {
            $id = is_array($item) ? ($item['media_id'] ?? null) : null;

            if (! is_numeric($id) || (int) $id <= 0 || isset($seen[(int) $id])) {
                continue;
            }

            $seen[(int) $id] = true;
            $alt = is_array($item['alt'] ?? null) ? $item['alt'] : [];

            $items[] = [
                'media_id' => (int) $id,
                'is_cover' => (bool) ($item['is_cover'] ?? false),
                'alt' => collect(array_keys(Bilingual::LOCALES))
                    ->mapWithKeys(fn (string $locale): array => [$locale => filled($alt[$locale] ?? null) ? trim((string) $alt[$locale]) : null])
                    ->all(),
            ];
        }

        $coverIndex = collect($items)->search(fn (array $item): bool => $item['is_cover']);

        foreach ($items as $index => $item) {
            $items[$index]['is_cover'] = $index === ($coverIndex === false ? 0 : $coverIndex);
        }

        return $items;
    }

    /**
     * @param  list<array{media_id: int, is_cover: bool, alt: array<string, string|null>}>  $items
     */
    public function saveImages(Product $record, array $items): void
    {
        DB::transaction(function () use ($record, $items): void {
            $ids = array_column($items, 'media_id');

            // Ảnh bị bỏ khỏi gallery (file trong thư viện vẫn giữ nguyên).
            $record->images()->whereNotIn('media_id', $ids)->get()->each->delete();

            $existing = $record->images()->with('translations')->get()->keyBy('media_id');

            foreach ($items as $index => $item) {
                /** @var ProductImage $image */
                $image = $existing[$item['media_id']] ?? new ProductImage(['product_id' => $record->getKey(), 'media_id' => $item['media_id']]);
                $image->fill(['is_cover' => $item['is_cover'], 'sort_order' => $index + 1]);

                $emptyLocales = [];

                foreach ($item['alt'] as $locale => $alt) {
                    if (filled($alt)) {
                        $image->translateOrNew($locale)->alt = $alt;
                    } else {
                        $emptyLocales[] = $locale;
                    }
                }

                $image->save();

                // Xóa sau khi save: deleteTranslations() nạp lại quan hệ, làm mất thay đổi chưa lưu.
                if ($emptyLocales !== []) {
                    $image->deleteTranslations($emptyLocales);
                }
            }
        });

        $record->unsetRelation('images');
    }

    /**
     * Thông tin hiển thị (url thumb, tên) cho các ảnh đang có trong state.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMediaItems(): array
    {
        $ids = array_column($this->normalizeState($this->getState()), 'media_id');

        if ($ids === []) {
            return [];
        }

        return Media::query()
            ->with('translations')
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (Media $media): array => [$media->getKey() => [
                ...$media->toPickerItem(),
                'media_alt' => collect(array_keys(Bilingual::LOCALES))
                    ->mapWithKeys(fn (string $locale): array => [$locale => (string) $media->translate($locale, false)?->alt])
                    ->all(),
            ]])
            ->all();
    }
}
