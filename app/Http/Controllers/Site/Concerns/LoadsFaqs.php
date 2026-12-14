<?php

namespace App\Http\Controllers\Site\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

trait LoadsFaqs
{
    /** FAQ đang bật + đã xuất bản ở ngôn ngữ này của sản phẩm / danh mục / trang. */
    protected function faqs(Model $model, string $locale): Collection
    {
        return $model->faqs()
            ->where('is_active', true)
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true))
            ->with('translations')
            ->get()
            ->map(fn ($faq) => ['question' => $faq->translate($locale)->question, 'answer' => $faq->translate($locale)->answer]);
    }
}
