<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * SEO kỹ thuật (P7, CLAUDE.md mục 9): URL tuyệt đối theo APP_URL, cặp hreflang, ảnh OG, JSON-LD.
 * Controller truyền mảng 'seo' cho layout: hreflang, image, type, schema (danh sách JSON-LD).
 * KHÔNG điền giá / đánh giá / số liệu không có thật trong JSON-LD.
 */
class Seo
{
    /** Đường dẫn tương đối → URL đầy đủ theo APP_URL (vd. https://smacus.vn/vi/...). */
    public static function absolute(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        return Str::startsWith($url, ['http://', 'https://']) ? $url : rtrim(config('app.url'), '/').'/'.ltrim($url, '/');
    }

    /** URL đầy đủ của trang đang xem (không có query), theo APP_URL. */
    public static function current(): string
    {
        return self::absolute('/'.ltrim(request()->path(), '/'));
    }

    /**
     * URL cả hai ngôn ngữ của cùng một nội dung (đều đang hiển thị) → dùng cho hreflang.
     * Chỉ một bản có thì trả null (CLAUDE.md mục 5: chỉ xuất hreflang khi cả hai bản đều đã xuất bản).
     *
     * @return array{vi: string, en: string}|null
     */
    public static function pair(Model|string $candidate): ?array
    {
        $urls = [];
        foreach (['vi', 'en'] as $locale) {
            $url = is_string($candidate) ? PublicUrl::path($candidate, $locale) : PublicUrl::visible($candidate, $locale);
            if (! $url) {
                return null;
            }
            $urls[$locale] = $url;
        }

        return $urls;
    }

    /** Ảnh đầu tiên có thật trong các ứng viên (id media / Media / URL) → URL đầy đủ, bản large. */
    public static function image(mixed ...$candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (is_numeric($candidate)) {
                $candidate = Media::query()->find($candidate);
            }
            if ($candidate instanceof Media && $candidate->isImage()) {
                return self::absolute($candidate->url('large'));
            }
            if (is_string($candidate) && filled($candidate)) {
                return self::absolute($candidate);
            }
        }

        return null;
    }

    /** Thẻ <script type="application/ld+json"> an toàn (không để lọt </script>). */
    public static function jsonLd(array $data): HtmlString
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return new HtmlString('<script type="application/ld+json">'.$json.'</script>');
    }

    /** Bỏ các khóa rỗng (null, '', []) để JSON-LD gọn, không có trường trống. */
    public static function clean(array $data): array
    {
        return array_filter(
            array_map(fn ($v) => is_array($v) ? self::clean($v) : $v, $data),
            fn ($v) => ! ($v === null || $v === '' || $v === []),
        );
    }

    public static function plain(?string $html, int $limit = 300): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $text === '' ? null : Str::limit($text, $limit);
    }

    // ---------- JSON-LD ----------

    /** Tổ chức (công ty) — dữ liệu từ Cài đặt. */
    public static function organization(array $site): array
    {
        return self::clean([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => self::absolute('/').'#organization',
            'name' => $site['name'],
            'alternateName' => $site['brand'] !== $site['name'] ? $site['brand'] : null,
            'url' => self::absolute('/'.$site['locale']),
            'logo' => self::absolute($site['logo']),
            'email' => $site['email'],
            'telephone' => $site['hotline'],
            'taxID' => $site['tax_code'] ?? null,
            'address' => $site['address'] ? ['@type' => 'PostalAddress', 'streetAddress' => self::plain($site['address']), 'addressCountry' => 'VN'] : null,
            'sameAs' => array_values(array_filter([$site['facebook_url']])),
        ]);
    }

    /** Doanh nghiệp tại địa phương (chỉ bản tiếng Việt, cần có địa chỉ). */
    public static function localBusiness(array $site): ?array
    {
        if (! $site['address']) {
            return null;
        }

        return self::clean([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => self::absolute('/vi').'#localbusiness',
            'name' => $site['name'],
            'url' => self::absolute('/vi'),
            'image' => self::absolute($site['logo']),
            'logo' => self::absolute($site['logo']),
            'email' => $site['email'],
            'telephone' => $site['hotline'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => self::plain($site['address']), 'addressCountry' => 'VN'],
            'parentOrganization' => ['@id' => self::absolute('/').'#organization'],
        ]);
    }

    public static function website(array $site): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $site['brand'],
            'url' => self::absolute('/'.$site['locale']),
            'inLanguage' => $site['locale'] === 'vi' ? 'vi-VN' : 'en-US',
            'publisher' => ['@id' => self::absolute('/').'#organization'],
        ];
    }

    /** Breadcrumb: Trang chủ + các mục (mục cuối không có url = trang đang xem). */
    public static function breadcrumbs(array $items, string $locale): array
    {
        $list = [['label' => __('site.breadcrumb_home'), 'url' => '/'.$locale], ...$items];
        $last = count($list) - 1;

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($list)->values()->map(fn (array $item, int $i) => self::clean([
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['label'],
                'item' => $i === $last ? self::current() : self::absolute($item['url'] ?? null),
            ]))->all(),
        ];
    }

    /** FAQPage từ danh sách hỏi–đáp đang hiển thị trên trang. */
    public static function faq(Collection $faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ])->values()->all(),
        ];
    }

    /**
     * Sản phẩm: tên, mã, ảnh, mô tả, thương hiệu, danh mục, thông số (thuộc tính admin nhập).
     * Không có giá / đánh giá (không bịa).
     */
    public static function product(array $data): array
    {
        return self::clean([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $data['name'],
            'sku' => $data['code'],
            'mpn' => $data['code'],
            'url' => self::current(),
            'image' => array_values(array_map(self::absolute(...), $data['images'])),
            'description' => self::plain($data['description'], 500),
            'brand' => ['@type' => 'Brand', 'name' => config('app.name')],
            'manufacturer' => ['@id' => self::absolute('/').'#organization'],
            'category' => $data['category'],
            'additionalProperty' => collect($data['specs'])->map(fn (array $s) => [
                '@type' => 'PropertyValue', 'name' => $s['name'], 'value' => $s['value'],
            ])->values()->all(),
        ]);
    }

    public static function article(array $data): array
    {
        return self::clean([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => Str::limit($data['title'], 110),
            'description' => self::plain($data['description'], 300),
            'image' => array_values(array_filter([self::absolute($data['image'])])),
            'datePublished' => $data['published']?->toIso8601String(),
            'dateModified' => ($data['modified'] ?? $data['published'])?->toIso8601String(),
            'inLanguage' => $data['locale'] === 'vi' ? 'vi-VN' : 'en-US',
            'mainEntityOfPage' => self::current(),
            'author' => ['@id' => self::absolute('/').'#organization'],
            'publisher' => ['@id' => self::absolute('/').'#organization'],
        ]);
    }
}
