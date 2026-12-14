<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Lọc HTML từ CKEditor trước khi hiển thị public (chống XSS).
 * Giữ: thẻ định dạng, bảng, ảnh, link, video nhúng (YouTube/Vimeo), màu chữ / màu nền (style inline),
 * cỡ chữ (class text-small / text-big / text-huge), căn lề, kích thước ảnh.
 * Dùng DOMDocument có sẵn trong PHP (tương thích PHP 8.3, không cần thư viện ngoài).
 */
class HtmlSanitizer
{
    /** Thẻ được giữ => thuộc tính riêng được phép (ngoài class, style). */
    private const TAGS = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'del' => [], 'sub' => [], 'sup' => [],
        'mark' => [], 'code' => [], 'pre' => [], 'span' => [], 'div' => [], 'hr' => [], 'blockquote' => [],
        'ul' => [], 'ol' => ['start', 'reversed'], 'li' => [],
        'a' => ['href', 'target', 'rel', 'title'],
        'figure' => [], 'figcaption' => [],
        'img' => ['src', 'alt', 'width', 'height', 'srcset', 'sizes', 'loading'],
        'table' => [], 'caption' => [], 'colgroup' => [], 'col' => ['span'], 'thead' => [], 'tbody' => [], 'tfoot' => [],
        'tr' => [], 'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'allow', 'allowfullscreen', 'title'],
    ];

    /** Thẻ bị xóa cả nội dung bên trong. Thẻ lạ khác: bỏ thẻ, giữ chữ bên trong. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'frame', 'frameset', 'applet', 'head', 'title'];

    /** Thuộc tính CSS được giữ trong style="…" (màu chữ, màu nền, căn lề, bảng, kích thước ảnh). */
    private const CSS = [
        'color', 'background-color', 'text-align', 'vertical-align', 'width', 'height', 'max-width', 'aspect-ratio',
        'border', 'border-color', 'border-style', 'border-width', 'border-collapse', 'padding', 'float',
        'margin-left', 'margin-right', 'font-weight', 'font-style', 'text-decoration',
    ];

    /** Video nhúng: chỉ các nguồn này. */
    private const IFRAME_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.google.com'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root');

        if (! $root) {
            return e(strip_tags($html));
        }

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        // Duyệt trên bản sao vì danh sách con thay đổi khi xóa / bỏ thẻ.
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! array_key_exists($tag, self::TAGS)) {
                // Bỏ thẻ lạ, giữ phần bên trong (đã lọc).
                self::cleanChildren($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            if (! self::cleanAttributes($child, $tag)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanChildren($child);
        }
    }

    /** @return bool false = bỏ cả thẻ (vd. ảnh / iframe có nguồn không hợp lệ). */
    private static function cleanAttributes(DOMElement $el, string $tag): bool
    {
        $allowed = [...self::TAGS[$tag], 'class', 'style'];

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue ?? '');

            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);

                continue;
            }

            $clean = match ($name) {
                'href' => self::safeUrl($value, ['http', 'https', 'mailto', 'tel']),
                'src' => $tag === 'iframe' ? self::safeIframe($value) : self::safeUrl($value, ['http', 'https']),
                'srcset' => preg_match('#(javascript|data|vbscript):#i', $value) ? null : $value,
                'style' => self::safeStyle($value),
                'class' => trim(preg_replace('/[^A-Za-z0-9_\- ]/', '', $value)),
                'target' => $value === '_blank' ? '_blank' : null,
                'allowfullscreen', 'reversed' => $name, // thuộc tính không giá trị
                default => $value,
            };

            if ($clean === null || $clean === '') {
                $el->removeAttribute($attr->nodeName);
            } else {
                $el->setAttribute($name, $clean);
            }
        }

        if (in_array($tag, ['img', 'iframe'], true) && ! $el->hasAttribute('src')) {
            return false;
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }

        if ($tag === 'img' && ! $el->hasAttribute('loading')) {
            $el->setAttribute('loading', 'lazy');
        }

        if ($tag === 'iframe') {
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        }

        return true;
    }

    /** Đường dẫn tương đối (/uploads/…, #…) hoặc giao thức cho phép. */
    private static function safeUrl(string $url, array $schemes): ?string
    {
        $url = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
            return in_array(strtolower($m[1]), $schemes, true) ? $url : null;
        }

        return $url; // tương đối: /uploads/…, #muc, trang-khac
    }

    private static function safeIframe(string $url): ?string
    {
        $url = self::safeUrl($url, ['https']);
        $host = $url ? strtolower((string) parse_url($url, PHP_URL_HOST)) : '';

        return in_array($host, self::IFRAME_HOSTS, true) ? $url : null;
    }

    private static function safeStyle(string $style): ?string
    {
        $keep = [];

        foreach (explode(';', $style) as $rule) {
            if (! str_contains($rule, ':')) {
                continue;
            }

            [$prop, $value] = array_map('trim', explode(':', $rule, 2));
            $prop = strtolower($prop);

            if (! in_array($prop, self::CSS, true) || $value === '') {
                continue;
            }

            // Chặn url(), expression(), javascript:, ký tự thoát.
            if (preg_match('/(url\s*\(|expression|javascript:|@import|[<>\\\\{}])/i', $value)) {
                continue;
            }

            $keep[] = "{$prop}:{$value}";
        }

        return $keep ? implode(';', $keep) : null;
    }
}
