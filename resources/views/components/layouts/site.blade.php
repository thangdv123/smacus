@props([
    'title' => null,
    'description' => null,
    // Trang tương ứng ở ngôn ngữ kia (nút chọn ngôn ngữ). Mặc định: trang chủ.
    'alternates' => [],
    // Banner "Nhận báo giá" cuối trang (trang Liên hệ tắt vì đã có form) và form ngay trong banner (trang chủ).
    'quoteBanner' => true,
    'quoteForm' => false,
    // Trang không index (vd. trang cảm ơn, 404).
    'noindex' => false,
    // SEO (App\Support\Seo): hreflang (cặp URL vi/en khi cả 2 bản đều có), image (ảnh OG), type (website/article/product), schema (JSON-LD).
    'seo' => [],
])
@php
    $locale = $site['locale'];
    $alternates = array_merge(['vi' => '/vi', 'en' => '/en'], $alternates);
    $pageTitle = $title ? $title.' | '.$site['brand'] : $site['name'];
    $languages = __('site.languages');
    $quoteUrl = '#bao-gia';
    // Mục menu đang xem: đúng trang, hoặc trang con của nó (vd. /vi/san-pham/abc thuộc /vi/san-pham). Trang chủ chỉ khớp đúng.
    $currentPath = '/'.trim(request()->path(), '/');
    $seo = array_merge(['hreflang' => null, 'image' => null, 'type' => 'website', 'schema' => [], 'home' => false], $seo);
    if ($seo['home']) {
        $seo['schema'] = [...$seo['schema'], \App\Support\Seo::website($site), $locale === 'vi' ? \App\Support\Seo::localBusiness($site) : null];
    }
    // Canonical: URL theo APP_URL, bỏ query (sort, utm…), chỉ giữ ?page=N từ trang 2.
    $pageNumber = max(1, (int) request()->query('page', 1));
    $canonical = \App\Support\Seo::current().($pageNumber > 1 ? '?page='.$pageNumber : '');
    $ogImage = $seo['image'] ?: \App\Support\Seo::absolute($site['logo']);
    // Mẫu 2: header nền trắng + logo màu (thường); Mẫu 1: header navy + logo trắng.
    $lightHeader = \App\Support\SiteTheme::lightHeader($site['theme']);
    $headerLogo = $lightHeader ? ($site['logo'] ?: $site['logo_dark']) : $site['logo_dark'];
    $isActive = fn (?string $url): bool => $url && ($currentPath === $url || ($url !== '/'.$locale && str_starts_with($currentPath, rtrim($url, '/').'/')));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-theme="{{ $site['theme'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Dancing+Script:wght@600&family=Roboto:wght@300;400;500;700&display=swap&subset=vietnamese">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($noindex)
        <meta name="robots" content="noindex, follow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        {{-- hreflang: chỉ khi cả 2 bản đã xuất bản; trang 2+ của danh sách không khai báo --}}
        @if ($seo['hreflang'] && $pageNumber === 1)
            <link rel="alternate" hreflang="vi-VN" href="{{ \App\Support\Seo::absolute($seo['hreflang']['vi']) }}">
            <link rel="alternate" hreflang="en-US" href="{{ \App\Support\Seo::absolute($seo['hreflang']['en']) }}">
            <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Seo::absolute($seo['hreflang']['en']) }}">
        @endif
    @endif
    {{-- Open Graph / Twitter: chia sẻ Facebook, Zalo, LinkedIn… --}}
    <meta property="og:site_name" content="{{ $site['brand'] }}">
    <meta property="og:type" content="{{ $seo['type'] === 'article' ? 'article' : ($seo['type'] === 'product' ? 'product' : 'website') }}">
    <meta property="og:title" content="{{ $title ?: $site['name'] }}">
    @if ($description)<meta property="og:description" content="{{ $description }}">@endif
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'vi' ? 'vi_VN' : 'en_US' }}">
    @if ($seo['hreflang'])<meta property="og:locale:alternate" content="{{ $locale === 'vi' ? 'en_US' : 'vi_VN' }}">@endif
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    {{-- Dữ liệu có cấu trúc (JSON-LD): công ty trên mọi trang + của riêng trang --}}
    {{ \App\Support\Seo::jsonLd(\App\Support\Seo::organization($site)) }}
    @foreach (array_filter($seo['schema']) as $schema)
        {{ \App\Support\Seo::jsonLd($schema) }}
    @endforeach
    @stack('jsonld')
    {{-- Google Analytics 4 (mã đo lường nhập ở Cài đặt) --}}
    @if ($site['ga4'])
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $site['ga4'] }}"></script>
        <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', @js($site['ga4']));</script>
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-screen">
    {{-- ===== Thanh trên cùng: liên hệ + chọn ngôn ngữ ===== --}}
    <div class="hidden bg-topbar text-[13px] text-neutral-200 lg:block">
        <div class="container-site flex h-11 items-center justify-between gap-6">
            <div class="flex items-center gap-8">
                @if ($site['hotline'])
                    <a href="{{ $site['hotline_href'] }}" class="flex items-center gap-1.5 hover:text-brand-light" data-event="click_call">
                        <x-site.icon name="phone" class="size-3.5" />
                        {{ __('site.phone') }}: <span class="text-fire-light">{{ $site['hotline'] }}</span>
                    </a>
                @endif
                @if ($site['email'])
                    <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-1.5 hover:text-brand-light">
                        <x-site.icon name="mail" class="size-3.5" />
                        {{ __('site.email') }}: <span class="text-brand-light">{{ $site['email'] }}</span>
                    </a>
                @endif
                @if ($site['working_hours'])
                    <span class="flex items-center gap-1.5">
                        <x-site.icon name="clock" class="size-3.5" />
                        {{ __('site.working_hours') }}: <span class="text-brand-light">{{ $site['working_hours'] }}</span>
                    </span>
                @endif
            </div>

            {{-- Chọn ngôn ngữ (thay cho mục "Tài khoản" ở bản tham khảo) --}}
            <details class="group relative" data-dropdown>
                <summary class="flex cursor-pointer list-none items-center gap-1.5 py-2 hover:text-brand-light [&::-webkit-details-marker]:hidden">
                    <x-site.icon name="globe" class="size-4" />
                    {{ $languages[$locale] }}
                    <x-site.icon name="chevron-down" class="size-3 transition group-open:rotate-180" />
                </summary>
                <ul class="absolute right-0 z-50 mt-1 w-40 overflow-hidden rounded bg-white py-1 text-sm text-neutral-700 shadow-lg">
                    @foreach ($languages as $code => $label)
                        <li>
                            <a href="{{ route('language.switch', ['locale' => $code, 'to' => $alternates[$code]]) }}"
                               hreflang="{{ $code }}" lang="{{ $code }}"
                               @class(['flex items-center justify-between px-4 py-2 hover:bg-paper', 'font-semibold text-accent-dark' => $code === $locale])>
                                {{ $label }}
                                <span class="text-xs uppercase text-neutral-400">{{ $code }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        </div>
    </div>

    {{-- ===== Header ===== --}}
    <header @class(['sticky top-0 z-40', 'border-b border-neutral-200 bg-white text-ink shadow-sm' => $lightHeader, 'bg-ink text-white shadow-md' => ! $lightHeader]) data-header>
        <div class="container-site flex h-[72px] items-center justify-between gap-6 lg:h-[88px]">
            <button type="button" class="-ml-2 p-2 lg:hidden" data-nav-open aria-label="{{ __('site.menu') }}">
                <x-site.icon name="bars" class="size-7" />
            </button>

            <a href="{{ url('/'.$locale) }}" class="flex shrink-0 items-center" aria-label="{{ $site['name'] }}">
                @if ($headerLogo)
                    <img src="{{ $headerLogo }}" alt="{{ $site['name'] }}" class="h-12 w-auto lg:h-16">
                @else
                    <span @class(['font-display text-3xl font-bold uppercase tracking-[0.12em] lg:text-4xl', 'text-accent-dark' => $lightHeader, 'text-white' => ! $lightHeader])>{{ $site['brand'] }}</span>
                @endif
            </a>

            {{-- Menu desktop --}}
            <nav class="hidden lg:block" aria-label="{{ __('site.menu') }}">
                <ul class="flex items-center gap-1">
                    @foreach ($site['header_menu'] as $item)
                        <li class="group/l1 relative">
                            <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif
                               @class(['flex items-center gap-1 px-3 py-8 font-display text-[17px] font-semibold uppercase tracking-wide transition',
                                       $lightHeader ? 'hover:text-accent' : 'hover:text-brand-light',
                                       ($lightHeader ? 'text-accent' : 'text-brand-light') => $isActive($item['url'])])>
                                {{ $item['label'] }}
                                @if ($item['children'])
                                    <x-site.icon name="chevron-down" class="size-3" />
                                @endif
                            </a>
                            @if ($item['children'])
                                <ul class="invisible absolute left-0 top-full z-50 min-w-60 translate-y-2 border-t-2 border-brand bg-white py-2 text-[15px] text-neutral-700 opacity-0 shadow-xl transition group-hover/l1:visible group-hover/l1:translate-y-0 group-hover/l1:opacity-100 group-focus-within/l1:visible group-focus-within/l1:opacity-100">
                                    @foreach ($item['children'] as $child)
                                        <li class="group/l2 relative">
                                            <a href="{{ $child['url'] }}" @if ($child['new_tab']) target="_blank" rel="noopener" @endif
                                               class="flex items-center justify-between gap-4 px-5 py-2 hover:bg-paper hover:text-accent-dark">
                                                {{ $child['label'] }}
                                                @if ($child['children'])
                                                    <x-site.icon name="chevron-right" class="size-3" />
                                                @endif
                                            </a>
                                            @if ($child['children'])
                                                <ul class="invisible absolute left-full top-0 min-w-56 border-t-2 border-brand bg-white py-2 opacity-0 shadow-xl transition group-hover/l2:visible group-hover/l2:opacity-100">
                                                    @foreach ($child['children'] as $grand)
                                                        <li>
                                                            <a href="{{ $grand['url'] }}" @if ($grand['new_tab']) target="_blank" rel="noopener" @endif class="block px-5 py-2 hover:bg-paper hover:text-accent-dark">{{ $grand['label'] }}</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            <a href="{{ $quoteUrl }}" class="btn-brand hidden !px-4 !py-2 lg:inline-flex" data-event="open_quote">{{ __('site.get_quote') }}</a>

            {{-- Chọn ngôn ngữ trên điện thoại --}}
            <div class="flex items-center gap-1 text-sm font-semibold uppercase lg:hidden">
                @foreach ($languages as $code => $label)
                    <a href="{{ route('language.switch', ['locale' => $code, 'to' => $alternates[$code]]) }}" hreflang="{{ $code }}"
                       @class(['rounded px-2 py-1', 'bg-brand text-on-brand' => $code === $locale, ($lightHeader ? 'text-neutral-500' : 'text-neutral-300') => $code !== $locale])>{{ $code }}</a>
                @endforeach
            </div>
        </div>
    </header>

    {{-- ===== Menu điện thoại (trượt từ trái) ===== --}}
    <div class="fixed inset-0 z-50 hidden lg:hidden" data-nav-panel>
        <div class="absolute inset-0 bg-black/60" data-nav-close></div>
        <nav class="absolute inset-y-0 left-0 flex w-[85%] max-w-sm flex-col overflow-y-auto bg-ink text-white">
            <div class="flex items-center justify-between border-b border-white/10 px-4 py-4">
                @if ($site['logo_dark'])<img src="{{ $site['logo_dark'] }}" alt="{{ $site['name'] }}" class="h-10 w-auto">@else<span class="font-display text-2xl font-bold uppercase tracking-widest">{{ $site['brand'] }}</span>@endif
                <button type="button" class="p-1" data-nav-close aria-label="{{ __('site.close') }}"><x-site.icon name="x" class="size-7" /></button>
            </div>
            <ul class="flex-1 py-2 font-display text-lg uppercase tracking-wide">
                @foreach ($site['header_menu'] as $item)
                    <li class="border-b border-white/5">
                        @if ($item['children'])
                            <details class="group">
                                <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 [&::-webkit-details-marker]:hidden">
                                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                                    <x-site.icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                                </summary>
                                <ul class="bg-black/20 pb-2 font-sans text-[15px] normal-case tracking-normal">
                                    @foreach ($item['children'] as $child)
                                        <li><a href="{{ $child['url'] }}" class="block px-8 py-2 text-neutral-300 hover:text-brand-light">{{ $child['label'] }}</a></li>
                                        @foreach ($child['children'] as $grand)
                                            <li><a href="{{ $grand['url'] }}" class="block px-12 py-1.5 text-sm text-neutral-400 hover:text-brand-light">{{ $grand['label'] }}</a></li>
                                        @endforeach
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif class="block px-4 py-3 hover:text-brand-light">{{ $item['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="space-y-2 border-t border-white/10 p-4 text-sm text-neutral-300">
                @if ($site['hotline'])<a href="{{ $site['hotline_href'] }}" class="flex items-center gap-2" data-event="click_call"><x-site.icon name="phone" /> {{ $site['hotline'] }}</a>@endif
                @if ($site['email'])<a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2"><x-site.icon name="mail" /> {{ $site['email'] }}</a>@endif
                @if ($site['working_hours'])<p class="flex items-center gap-2"><x-site.icon name="clock" /> {{ $site['working_hours'] }}</p>@endif
                <a href="{{ $quoteUrl }}" class="btn-brand mt-3 w-full" data-nav-close>{{ __('site.get_quote') }}</a>
            </div>
        </nav>
    </div>

    <main>
        {{ $slot }}
    </main>

    {{-- ===== Banner "Nhận báo giá" (Giao diện → Banner). Trang chủ: form ngay trong banner; trang khác: nút mở popup. ===== --}}
    @if ($quoteBanner)
        <section id="bao-gia" class="relative isolate scroll-mt-24 overflow-hidden bg-ink">
            @if ($site['quote']['image'])
                <img src="{{ $site['quote']['image'] }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover">
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink/30 via-ink/70 to-ink/90"></div>
            @else
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_left,_var(--color-glow),_var(--color-ink)_65%)]"></div>
            @endif
            <div @class(['container-site grid items-center gap-10 py-16 lg:grid-cols-2', 'min-h-[420px]' => ! $quoteForm])>
                <div @class(['lg:col-start-2' => ! $quoteForm])>
                    <h2 @class(['font-display text-3xl font-semibold uppercase text-white', 'text-center' => ! $quoteForm])>{{ $site['quote']['title'] ?: __('site.home.quote_title') }}</h2>
                    <div class="mt-5 space-y-3 text-[15px] leading-7 text-neutral-100">
                        {!! nl2br(e($site['quote']['text'] ?: __('site.home.quote_text'))) !!}
                    </div>
                    <div @class(['mt-8 flex flex-wrap gap-3', 'justify-center' => ! $quoteForm])>
                        @unless ($quoteForm)
                            <a href="#bao-gia" class="btn-brand !px-10 !py-3.5 !normal-case !font-sans !text-base !font-medium" data-event="open_quote">{{ __('site.home.quote_button') }}</a>
                        @endunless
                        @if ($site['hotline'])
                            <a href="{{ $site['hotline_href'] }}" class="btn-outline-light !py-3.5" data-event="click_call"><x-site.icon name="phone" /> {{ $site['hotline'] }}</a>
                        @endif
                    </div>
                </div>
                @if ($quoteForm)
                    <div class="bg-white p-6 shadow-xl sm:p-8 lg:order-last">
                        <p class="mb-1 font-display text-2xl font-semibold uppercase text-ink">{{ __('site.quote_form.title') }}</p>
                        <p class="mb-5 text-sm text-neutral-600">{{ __('site.quote_form.intro') }}</p>
                        <x-site.quote-form id="quote-inline" />
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ===== Footer (bố cục theo bản tham khảo: dòng liên kết → 3 cột → bản quyền) ===== --}}
    <footer class="border-t border-white/10 bg-ink pb-20 text-sm text-neutral-300 lg:pb-0">
        @if ($site['footer_menu'])
            <div class="border-b border-white/10">
                <ul class="container-site flex flex-wrap justify-center gap-x-8 gap-y-2 py-5 font-display text-[15px] font-semibold uppercase tracking-wide text-white">
                    @foreach ($site['footer_menu'] as $item)
                        <li><a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif class="hover:text-brand-light">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="container-site grid gap-10 py-12 md:grid-cols-2 lg:grid-cols-3">
            {{-- Cột 1: logo + giới thiệu + mạng xã hội --}}
            <div>
                <a href="{{ url('/'.$locale) }}" class="inline-block" aria-label="{{ $site['name'] }}">
                    @if ($site['logo_dark'])
                        <img src="{{ $site['logo_dark'] }}" alt="{{ $site['name'] }}" class="h-16 w-auto" loading="lazy">
                    @else
                        <span class="font-display text-3xl font-bold uppercase tracking-[0.12em] text-white">{{ $site['brand'] }}</span>
                    @endif
                </a>
                @if ($site['footer_about'])
                    <p class="mt-4 leading-6">{!! nl2br(e($site['footer_about'])) !!}</p>
                @endif
                <div class="mt-5 flex gap-3">
                    @if ($site['facebook_url'])
                        <a href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener" aria-label="Facebook" class="flex size-9 items-center justify-center rounded-full bg-white/10 hover:bg-brand hover:text-on-brand"><x-site.icon name="facebook" class="size-4" /></a>
                    @endif
                    @if ($site['zalo_href'])
                        <a href="{{ $site['zalo_href'] }}" target="_blank" rel="noopener" aria-label="Zalo" data-event="click_zalo" class="flex size-9 items-center justify-center rounded-full bg-white/10 text-[11px] font-bold hover:bg-brand hover:text-on-brand">Zalo</a>
                    @endif
                    @if ($site['whatsapp_href'])
                        <a href="{{ $site['whatsapp_href'] }}" target="_blank" rel="noopener" aria-label="WhatsApp" data-event="click_whatsapp" class="flex size-9 items-center justify-center rounded-full bg-white/10 hover:bg-brand hover:text-on-brand"><x-site.icon name="chat" class="size-4" /></a>
                    @endif
                </div>
            </div>

            {{-- Cột 2: thông tin công ty --}}
            <div>
                <p class="mb-4 font-display text-lg font-semibold uppercase tracking-wide text-white">{{ $site['name'] }}</p>
                <ul class="space-y-3">
                    @if ($site['address'])<li class="flex gap-2"><x-site.icon name="pin" class="mt-0.5 size-4 shrink-0 text-brand-light" /> <span>{!! nl2br(e($site['address'])) !!}</span></li>@endif
                    @if ($site['tax_code'])<li class="flex gap-2"><x-site.icon name="id-card" class="mt-0.5 size-4 shrink-0 text-brand-light" /> <span>{{ __('site.tax_code') }}: {{ $site['tax_code'] }}</span></li>@endif
                    @if ($site['hotline'])<li class="flex gap-2"><x-site.icon name="phone" class="mt-0.5 size-4 shrink-0 text-fire-light" /> <a href="{{ $site['hotline_href'] }}" class="hover:text-brand-light" data-event="click_call">{{ $site['hotline'] }}</a></li>@endif
                    @if ($site['email'])<li class="flex gap-2"><x-site.icon name="mail" class="mt-0.5 size-4 shrink-0 text-brand-light" /> <a href="mailto:{{ $site['email'] }}" class="hover:text-brand-light">{{ $site['email'] }}</a></li>@endif
                    @if ($site['working_hours'])<li class="flex gap-2"><x-site.icon name="clock" class="mt-0.5 size-4 shrink-0 text-brand-light" /> {{ $site['working_hours'] }}</li>@endif
                </ul>
            </div>

            {{-- Cột 3: bài viết mới --}}
            <div>
                <p class="mb-4 font-display text-lg font-semibold uppercase tracking-wide text-white">{{ __('site.footer.latest_posts') }}</p>
                @if ($site['footer_posts'])
                    <ul class="space-y-4">
                        @foreach ($site['footer_posts'] as $post)
                            <li>
                                <a href="{{ $post['url'] }}" class="group flex gap-3">
                                    <span class="size-16 shrink-0 overflow-hidden bg-white/10">
                                        @if ($post['image'])<img src="{{ $post['image'] }}" alt="" loading="lazy" class="size-full object-cover">@endif
                                    </span>
                                    <span>
                                        <span class="line-clamp-2 text-white group-hover:text-brand-light">{{ $post['title'] }}</span>
                                        <time datetime="{{ $post['date']->toDateString() }}" class="mt-1 block text-xs text-neutral-400">{{ $post['date']->format('d/m/Y') }}</time>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ \App\Support\PublicUrl::path('news_index', $locale) }}" class="mt-4 inline-flex items-center gap-1 text-brand-light hover:text-white">{{ __('site.footer.view_more') }} <x-site.icon name="chevron-right" class="size-3" /></a>
                @endif
            </div>
        </div>
        <div class="border-t border-white/10 bg-topbar">
            <p class="container-site py-4 text-center text-xs text-neutral-400">© {{ $site['year'] }} {{ $site['name'] }}. {{ __('site.footer.rights') }}</p>
        </div>
    </footer>

    {{-- ===== Nút liên hệ nổi (thay "Giỏ hàng" ở bản tham khảo) ===== --}}
    @php
        $floating = array_filter([
            $site['hotline_href'] ? ['href' => $site['hotline_href'], 'icon' => 'phone', 'label' => __('site.call'), 'event' => 'click_call', 'blank' => false] : null,
            $site['zalo_href'] ? ['href' => $site['zalo_href'], 'icon' => 'chat', 'label' => __('site.zalo'), 'event' => 'click_zalo', 'blank' => true] : null,
            $site['whatsapp_href'] ? ['href' => $site['whatsapp_href'], 'icon' => 'chat', 'label' => __('site.whatsapp'), 'event' => 'click_whatsapp', 'blank' => true] : null,
            ['href' => $quoteUrl, 'icon' => 'doc', 'label' => __('site.get_quote'), 'event' => 'open_quote', 'blank' => false],
        ]);
    @endphp
    <div class="fixed inset-x-0 bottom-0 z-30 grid border-t border-neutral-200 bg-white shadow-[0_-2px_10px_rgba(0,0,0,.08)] lg:inset-x-auto lg:right-0 lg:bottom-1/4 lg:w-[88px] lg:rounded-l lg:border lg:shadow-lg"
         style="grid-template-columns: repeat({{ count($floating) }}, minmax(0, 1fr));">
        @foreach ($floating as $button)
            <a href="{{ $button['href'] }}" @if ($button['blank']) target="_blank" rel="noopener" @endif data-event="{{ $button['event'] }}"
               class="flex flex-col items-center gap-1 px-1 py-2 text-[11px] text-neutral-600 hover:text-accent-dark lg:col-span-full lg:py-3">
                <x-site.icon :name="$button['icon']" @class(['size-6', 'text-fire' => $button['event'] === 'click_call', 'text-accent-dark' => $button['event'] !== 'click_call']) />
                <span class="text-center leading-tight">{{ $button['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- ===== Popup "Nhận báo giá" — mở từ mọi nút có data-event="open_quote" ===== --}}
    <x-site.form-dialog name="quote" :title="__('site.quote_form.title')" :intro="__('site.quote_form.intro')">
        <x-site.quote-form id="quote-popup" />
    </x-site.form-dialog>
</body>
</html>
