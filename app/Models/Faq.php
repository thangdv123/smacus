<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Câu hỏi thường gặp. Gắn vào trang / sản phẩm / danh mục sản phẩm, hoặc FAQ chung (faqable null).
 */
class Faq extends Model implements TranslatableContract
{
    use Translatable;

    /** Loại đối tượng gắn FAQ (khóa = alias trong morph map, AppServiceProvider). */
    public const TARGET_TYPES = [
        'page' => 'Trang',
        'product' => 'Sản phẩm',
        'product_category' => 'Danh mục sản phẩm',
    ];

    /** @var list<string> */
    public $translatedAttributes = ['question', 'answer', 'is_published'];

    protected $fillable = ['faqable_type', 'faqable_id', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function faqable(): MorphTo
    {
        // withTrashed: vẫn hiện tên sản phẩm/danh mục/trang dù đang ở thùng rác.
        return $this->morphTo()->withTrashed();
    }

    public function scopeGeneral(Builder $query): Builder
    {
        return $query->whereNull('faqable_type');
    }

    /** "Chung" / "Sản phẩm: MAU-01 — Tên" / "Trang: Giới thiệu"… */
    public function targetLabel(): string
    {
        if (! $this->faqable_type) {
            return 'FAQ chung';
        }

        $type = self::TARGET_TYPES[$this->faqable_type] ?? $this->faqable_type;
        $target = $this->faqable;

        if (! $target) {
            return "{$type}: (đã xóa)";
        }

        return "{$type}: ".self::nameOf($target);
    }

    public static function nameOf(Model $target): string
    {
        return match (true) {
            $target instanceof Product => $target->code.' — '.($target->translate('vi', false)?->name ?? ''),
            $target instanceof Page => $target->translate('vi', false)?->title ?? ('#'.$target->getKey()),
            default => $target->translate('vi', false)?->name ?? ('#'.$target->getKey()),
        };
    }
}
