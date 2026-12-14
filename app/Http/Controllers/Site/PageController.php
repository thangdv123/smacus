<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\Concerns\LoadsFaqs;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use App\Support\LeadForms;
use App\Support\PublicUrl;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Trang tĩnh: /vi/{slug}, /en/{slug} (Giới thiệu, Liên hệ, OEM…). Route này đặt cuối cùng.
 * Trang Liên hệ có form báo giá; trang đại lý / xuất khẩu / OEM có form riêng (App\Support\LeadForms).
 */
class PageController extends Controller
{
    use LoadsFaqs;

    public function show(string $slug): View
    {
        $locale = app()->getLocale();

        $page = Page::query()
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('slug', $slug))
            ->with('translations')
            ->first();

        abort_unless($page && PublicUrl::visible($page, $locale), 404);

        $t = $page->translate($locale);

        return view('site.page', [
            'page' => $page,
            'title' => $t->seo_title ?: $t->title,
            'metaDescription' => $t->seo_description ?: Str::limit(trim(html_entity_decode(strip_tags((string) $t->content))), 160),
            'heading' => $t->title,
            'content' => HtmlSanitizer::clean($t->content),
            'faqs' => $this->faqs($page, $locale),
            'isContact' => $page->key === 'contact',
            // Trang Đăng ký đại lý / Xuất khẩu / Gia công OEM có form riêng (P6).
            'leadForm' => LeadForms::forPage($page->key),
            'breadcrumbs' => [['label' => $t->title]],
            'alternates' => PublicUrl::alternates([$page]),
            'seo' => ['hreflang' => Seo::pair($page), 'image' => Seo::image($page->og_image_id)],
        ]);
    }
}
