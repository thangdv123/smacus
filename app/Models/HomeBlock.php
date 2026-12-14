<?php

namespace App\Models;

use App\Enums\HomeBlockType;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Khối nội dung trang chủ (quy trình, vì sao chọn, khách hàng nói gì, đối tác).
 */
class HomeBlock extends Model implements TranslatableContract
{
    use Translatable;

    public $translatedAttributes = ['title', 'subtitle', 'content'];

    protected $fillable = ['type', 'media_id', 'icon', 'link_url', 'sort_order', 'is_active'];

    protected $attributes = ['sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => HomeBlockType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HomeBlock $block) {
            if (! $block->sort_order) {
                $block->sort_order = (int) static::query()->where('type', $block->type)->max('sort_order') + 1;
            }
        });
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** Các khối đang bật của một loại, có bản dịch ở ngôn ngữ đó (đối tác: không cần). */
    public static function forHome(HomeBlockType $type, string $locale): Collection
    {
        return static::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->when($type->needsTranslation(), fn (Builder $q) => $q->whereHas('translations', fn (Builder $t) => $t->where('locale', $locale)))
            ->with(['translations', 'media.translations'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
