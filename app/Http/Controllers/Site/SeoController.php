<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Support\PublicUrl;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Sitemap (index + sitemap-vi.xml / sitemap-en.xml), robots.txt, llms.txt — P7, CLAUDE.md mục 5, 9.
 * Chỉ liệt kê nội dung đang hiển thị (cùng quy tắc PublicUrl::visible với menu và trang public).
 * URL đầy đủ theo APP_URL (production: https://smacus.vn).
 */
class SeoController extends Controller
{
    /** Bot AI được phép đọc (CLAUDE.md mục 9). */
    private const AI_BOTS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Google-Extended'];

    public function sitemapIndex(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (['vi', 'en'] as $locale) {
            $lastmod = $this->entries($locale)->pluck('lastmod')->filter()->max();
            $xml .= '  <sitemap><loc>'.e(Seo::absolute("/sitemap-{$locale}.xml")).'</loc>'
                .($lastmod ? '<lastmod>'.$lastmod->toAtomString().'</lastmod>' : '').'</sitemap>'."\n";
        }

        return $this->xml($xml.'</sitemapindex>');
    }

    public function sitemap(string $locale): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($this->entries($locale) as $entry) {
            $xml .= '  <url>'."\n".'    <loc>'.e(Seo::absolute($entry['url'])).'</loc>'."\n";
            if ($entry['lastmod']) {
                $xml .= '    <lastmod>'.$entry['lastmod']->toAtomString().'</lastmod>'."\n";
            }
            // Bản ngôn ngữ kia (chỉ khi cả 2 bản đều đã xuất bản) — giống thẻ hreflang trong trang.
            if ($entry['pair']) {
                foreach (['vi-VN' => 'vi', 'en-US' => 'en', 'x-default' => 'en'] as $hreflang => $l) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="'.$hreflang.'" href="'.e(Seo::absolute($entry['pair'][$l])).'"/>'."\n";
                }
            }
            $xml .= '  </url>'."\n";
        }

        return $this->xml($xml.'</urlset>');
    }

    public function robots(): Response
    {
        // Không ghi đường dẫn admin vào đây (lộ địa chỉ trang quản trị); admin đã có noindex + đăng nhập.
        $rules = [
            'Allow: /',
            'Disallow: /livewire/',
            'Disallow: /ngon-ngu/',
            'Disallow: /*?sort=',
        ];
        foreach (['vi', 'en'] as $locale) {
            $rules[] = 'Disallow: '.PublicUrl::path('quote_thanks', $locale);
            $rules[] = 'Disallow: '.str_replace('{slug}', '', config("public_urls.lead_thanks.{$locale}"));
        }

        $lines = [];
        // Bot có nhóm riêng sẽ bỏ qua nhóm '*', nên nhóm nào cũng ghi đủ luật.
        foreach (['*', ...self::AI_BOTS] as $agent) {
            $lines[] = 'User-agent: '.$agent;
            array_push($lines, ...$rules);
            $lines[] = '';
        }
        $lines[] = 'Sitemap: '.Seo::absolute('/sitemap.xml');

        return $this->text(implode("\n", $lines)."\n");
    }

    /** llms.txt: tóm tắt website cho công cụ AI (Markdown), chỉ dùng dữ liệu thật trong admin. */
    public function llms(): Response
    {
        $brand = config('app.name');
        $company = Setting::get('company_name', 'en') ?: Setting::get('company_name', 'vi');
        $about = Setting::get('footer_about', 'en') ?: Setting::get('footer_about', 'vi');

        $out = ["# {$brand}".($company && $company !== $brand ? " ({$company})" : '')];
        if ($about) {
            $out[] = '';
            $out[] = '> '.Seo::plain($about, 500);
        }
        $out[] = '';
        $out[] = '- English: '.Seo::absolute('/en');
        $out[] = '- Tiếng Việt: '.Seo::absolute('/vi');

        foreach (['en' => ['Products', 'Company pages', 'News'], 'vi' => ['Sản phẩm', 'Thông tin công ty', 'Tin tức']] as $locale => $headings) {
            $sections = [
                $headings[0] => [['name' => $headings[0], 'url' => PublicUrl::path('products_index', $locale), 'text' => null], ...$this->links(ProductCategory::query(), $locale, 'description')],
                $headings[1] => $this->links(Page::query()->orderByRaw('`key` is null')->orderBy('id'), $locale, 'seo_description'),
                $headings[2] => [['name' => $headings[2], 'url' => PublicUrl::path('news_index', $locale), 'text' => null], ...$this->links(NewsCategory::query(), $locale, 'description')],
            ];
            foreach ($sections as $heading => $links) {
                if (! $links) {
                    continue;
                }
                $out[] = '';
                $out[] = "## {$heading} (".($locale === 'vi' ? 'Tiếng Việt' : 'English').')';
                $out[] = '';
                foreach ($links as $link) {
                    $out[] = '- ['.$link['name'].']('.Seo::absolute($link['url']).')'.($link['text'] ? ': '.$link['text'] : '');
                }
            }
        }

        $contact = array_filter([
            'Phone' => Setting::get('hotline'),
            'WhatsApp' => Setting::get('whatsapp'),
            'Email' => Setting::get('email'),
            'Address' => Seo::plain(Setting::get('address', 'en') ?: Setting::get('address', 'vi')),
        ]);
        if ($contact) {
            $out[] = '';
            $out[] = '## Contact';
            $out[] = '';
            foreach ($contact as $label => $value) {
                $out[] = "- {$label}: {$value}";
            }
        }
        $out[] = '';
        $out[] = '## Sitemap';
        $out[] = '';
        $out[] = '- '.Seo::absolute('/sitemap.xml');

        return $this->text(implode("\n", $out)."\n");
    }

    /**
     * Các URL đang hiển thị ở một ngôn ngữ: trang chủ, trang tổng, danh mục, sản phẩm, chuyên mục, bài viết, trang tĩnh.
     *
     * @return Collection<int, array{url: string, lastmod: ?Carbon, pair: ?array}>
     */
    private function entries(string $locale): Collection
    {
        $entries = collect(['home', 'products_index', 'news_index'])
            ->map(fn (string $key) => ['url' => PublicUrl::path($key, $locale), 'lastmod' => null, 'pair' => Seo::pair($key)]);

        foreach ([ProductCategory::query(), Product::query(), NewsCategory::query(), Post::query(), Page::query()] as $query) {
            $query->with('translations')->orderBy('id')->get()->each(function (Model $model) use ($entries, $locale): void {
                if ($url = PublicUrl::visible($model, $locale)) {
                    $translation = $model->translate($locale, false);
                    $entries->push([
                        'url' => $url,
                        'lastmod' => collect([$model->updated_at, $translation?->updated_at])->filter()->max(),
                        'pair' => Seo::pair($model),
                    ]);
                }
            });
        }

        return $entries;
    }

    /** Liên kết cho llms.txt: tên + URL + mô tả ngắn (của nội dung đang hiển thị). */
    private function links($query, string $locale, string $textField): array
    {
        return $query->with('translations')->get()
            ->map(function (Model $model) use ($locale, $textField): ?array {
                $url = PublicUrl::visible($model, $locale);
                $t = $model->translate($locale, false);

                return $url ? ['name' => $t->name ?? $t->title, 'url' => $url, 'text' => Seo::plain($t->{$textField} ?? null, 160)] : null;
            })
            ->filter()->values()->all();
    }

    private function xml(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }

    private function text(string $body, string $type = 'text/plain'): Response
    {
        return response($body, 200, ['Content-Type' => $type.'; charset=UTF-8']);
    }
}
