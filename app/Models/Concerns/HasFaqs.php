<?php

namespace App\Models\Concerns;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Model có FAQ gắn kèm (trang, sản phẩm, danh mục). Xóa hẳn model thì xóa luôn FAQ của nó.
 */
trait HasFaqs
{
    public static function bootHasFaqs(): void
    {
        $event = method_exists(static::class, 'forceDeleted') ? 'forceDeleted' : 'deleted';

        static::$event(fn ($model) => $model->faqs()->get()->each->delete());
    }

    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('sort_order');
    }
}
