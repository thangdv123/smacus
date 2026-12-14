<?php

namespace App\View\Composers;

use App\Models\Media;
use App\Models\Menu;
use App\Models\Post;
use App\Support\PublicUrl;
use App\Models\Setting;
use Illuminate\View\View;

/**
 * Dữ liệu dùng chung cho layout public: thông tin liên hệ (Cài đặt), logo, menu đầu trang / chân trang.
 */
class SiteComposer
{
    /** Tính 1 lần mỗi request cho mỗi ngôn ngữ (layout và trang con cùng dùng). */
    private array $cache = [];

    public function compose(View $view): void
    {
        $locale = app()->getLocale();
        $view->with('site', $this->cache[$locale] ??= $this->data($locale));
    }

    private function data(string $locale): array
    {
        $image = function (?string $key, string $variant = 'original') {
            $media = ($id = Setting::get($key)) ? Media::query()->find($id) : null;

            return $media?->isImage() ? $media->url($variant === 'original' ? null : $variant) : null;
        };
        $logo = $image('logo_id');
        $digits = fn (?string $phone): string => preg_replace('/\D+/', '', (string) $phone);
        $zalo = Setting::get('zalo');
        $whatsapp = Setting::get('whatsapp');
        $hotline = Setting::get('hotline');

        return [
            'locale' => $locale,
            'name' => Setting::get('company_name', $locale) ?: Setting::get('company_name', 'vi') ?: config('app.name'),
            'brand' => config('app.name'),
            'logo' => $logo,
            // Logo trắng cho nền tối (header, chân trang); chưa có thì dùng logo thường.
            'logo_dark' => $image('logo_dark_id') ?: $logo,
            'footer_about' => Setting::get('footer_about', $locale),
            'facebook_url' => Setting::get('facebook_url'),
            'footer_posts' => $this->latestPosts($locale),
            // Banner "Nhận báo giá" cuối mọi trang (Giao diện → Banner).
            'quote' => [
                'title' => Setting::get('quote_title', $locale),
                'text' => Setting::get('quote_text', $locale),
                'image' => $image('quote_image_id', 'large'),
            ],
            'hotline' => $hotline,
            'hotline_href' => $hotline ? 'tel:'.preg_replace('/[^\d+]/', '', $hotline) : null,
            'email' => Setting::get('email'),
            'tax_code' => Setting::get('tax_code'),
            'address' => Setting::get('address', $locale),
            'working_hours' => Setting::get('working_hours', $locale),
            // Zalo: số VN 0xxx → zalo.me/0xxx.
            'zalo_href' => $zalo ? 'https://zalo.me/'.$digits($zalo) : null,
            'whatsapp_href' => $whatsapp ? 'https://wa.me/'.$digits($whatsapp) : null,
            'header_menu' => Menu::tree('header', $locale),
            'footer_menu' => Menu::tree('footer', $locale),
            'year' => now()->year,
            // Mẫu giao diện (Giao diện → Mẫu giao diện): mau-1 header navy, mau-2 header trắng.
            'theme' => \App\Support\SiteTheme::current(),
            // Mã GA4 (Cài đặt), chỉ nhận dạng G-XXXXXXX.
            'ga4' => preg_match('/^G-[A-Z0-9]{4,20}$/', (string) Setting::get('ga4_measurement_id')) ? Setting::get('ga4_measurement_id') : null,
        ];
    }

    /** 2 bài mới nhất đã xuất bản ở ngôn ngữ này (cột "Bài viết mới" chân trang). */
    private function latestPosts(string $locale): array
    {
        return Post::query()
            ->whereHas('translations', fn ($q) => $q->where('locale', $locale)->where('is_published', true))
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['translations', 'coverImage'])
            ->latest('published_at')
            ->limit(2)
            ->get()
            ->map(fn (Post $post) => [
                'title' => $post->translate($locale)->title,
                'url' => PublicUrl::forModel($post, $locale),
                'image' => $post->coverImage?->isImage() ? $post->coverImage->url('thumb') : null,
                'date' => $post->published_at,
            ])
            ->all();
    }
}
