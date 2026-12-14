{{-- Trang chủ — thứ tự khu theo trang tham khảo chủ dự án gửi. Khu không có dữ liệu thì ẩn. --}}
@php
    $brand = $site['brand'];
    $productsUrl = \App\Support\PublicUrl::path('products_index', $site['locale']);
    // Slogan: phần trong *...* được tô màu.
    $highlight = fn (?string $text) => preg_replace('/\*(.+?)\*/u', '<span class="text-brand">$1</span>', e((string) $text));
@endphp
<x-layouts.site :description="$hero['subtitle']">

    {{-- 1. Banner: slide (Khối trang chủ → Slide banner); chưa có slide thì dùng banner trong Cài đặt --}}
    @if ($slides->isNotEmpty())
        <section class="relative isolate h-[460px] overflow-hidden bg-ink sm:h-[540px] lg:h-[640px]" data-slider aria-roledescription="carousel">
            @foreach ($slides as $slide)
                <div @class(['absolute inset-0 transition-opacity duration-1000 ease-out', 'opacity-100 z-10' => $loop->first, 'opacity-0 pointer-events-none' => ! $loop->first])
                     data-slide aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slides->count() }}" @unless ($loop->first) aria-hidden="true" @endunless>
                    <img src="{{ $slide['image'] }}" alt="{{ $slide['alt'] }}" class="slide-zoom absolute inset-0 size-full object-cover"
                         @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                    {{-- Lớp phủ xanh navy đậm bên trái để chữ dễ đọc --}}
                    <div class="absolute inset-0 bg-gradient-to-r from-ink/90 via-ink/60 to-ink/10"></div>
                    <div class="container-site relative flex h-full items-center">
                        <div class="slide-text max-w-xl text-white">
                            @if ($slide['eyebrow'])
                                <p class="mb-3 inline-flex items-center gap-3 font-display text-sm font-semibold uppercase tracking-[0.2em] text-brand-light sm:text-base">
                                    <span class="h-px w-10 bg-brand-light"></span>{{ $slide['eyebrow'] }}
                                </p>
                            @endif
                            @if ($loop->first)
                                <h1 class="font-display text-4xl font-bold uppercase leading-[1.05] text-white sm:text-5xl lg:text-6xl">{{ $slide['title'] }}</h1>
                            @else
                                <h2 class="font-display text-4xl font-bold uppercase leading-[1.05] text-white sm:text-5xl lg:text-6xl">{{ $slide['title'] }}</h2>
                            @endif
                            @if ($slide['content'])
                                <p class="mt-4 max-w-lg text-[15px] leading-7 text-neutral-200 sm:text-base">{{ $slide['content'] }}</p>
                            @endif
                            <div class="mt-8 flex flex-wrap gap-3">
                                <a href="{{ $slide['url'] }}" class="btn-brand">{{ __('site.view_detail') }}</a>
                                <a href="#bao-gia" class="btn-outline-light" data-event="open_quote">{{ __('site.get_quote') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($slides->count() > 1)
                {{-- Điều hướng: ‹ chấm › ở giữa phía dưới (tránh thanh liên hệ nổi bên phải) --}}
                <div class="absolute inset-x-0 bottom-6 z-20 flex items-center justify-center gap-4">
                    <button type="button" data-slider-prev aria-label="‹" class="flex size-9 items-center justify-center border border-white/30 text-white transition hover:border-brand hover:bg-brand">
                        <x-site.icon name="chevron-left" class="size-4" />
                    </button>
                    <div class="flex gap-2">
                        @foreach ($slides as $slide)
                            <button type="button" data-slider-dot="{{ $loop->index }}" aria-label="{{ $loop->iteration }}"
                                    @class(['h-1.5 rounded-full transition-all', 'w-10 bg-brand' => $loop->first, 'w-5 bg-white/50 hover:bg-white' => ! $loop->first])></button>
                        @endforeach
                    </div>
                    <button type="button" data-slider-next aria-label="›" class="flex size-9 items-center justify-center border border-white/30 text-white transition hover:border-brand hover:bg-brand">
                        <x-site.icon name="chevron-right" class="size-4" />
                    </button>
                </div>
            @endif
        </section>
    @else
    <section class="relative isolate overflow-hidden bg-ink">
        @if ($hero['image'])
            <img src="{{ $hero['image'] }}" alt="" class="absolute inset-0 -z-10 size-full object-cover" fetchpriority="high">
            <div class="absolute inset-0 -z-10 bg-ink/45"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_#24508f,_#10264a_70%)]"></div>
        @endif
        <div class="container-site flex min-h-[340px] flex-col items-center justify-center py-20 text-center sm:min-h-[480px] lg:min-h-[560px]">
            <p class="mb-2 text-base text-neutral-200 sm:text-lg">{{ $site['name'] }}</p>
            <h1 class="max-w-4xl font-sans text-4xl font-light leading-tight text-white sm:text-5xl lg:text-6xl">{{ $hero['title'] ?: $brand }}</h1>
            @if ($hero['subtitle'])
                <p class="mt-4 max-w-2xl text-sm text-neutral-200 sm:text-base">{{ $hero['subtitle'] }}</p>
            @endif
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ $productsUrl }}" class="btn-brand">{{ __('site.view_products') }}</a>
                <a href="#bao-gia" class="btn-outline-light" data-event="open_quote">{{ __('site.get_quote') }}</a>
            </div>
        </div>
    </section>
    @endif

    {{-- 2. Quy trình (các bước) --}}
    @if ($steps->isNotEmpty())
        <section class="py-16 lg:py-20">
            <div class="container-site">
                <x-site.section-title :parts="__('site.home.steps', ['brand' => $brand])" class="mb-12" />
                <div class="grid gap-12 md:grid-cols-3 md:gap-8">
                    @foreach ($steps as $i => $step)
                        <div class="relative text-center">
                            @if (! $loop->last)
                                <svg class="absolute top-16 -right-10 hidden w-16 text-neutral-400 md:block lg:-right-14 lg:w-20" viewBox="0 0 80 30" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    @if ($i % 2 === 0)
                                        <path d="M2 22 C 25 -4, 55 -4, 76 20 M68 12 L77 21 L65 24" />
                                    @else
                                        <path d="M2 8 C 25 34, 55 34, 76 10 M65 6 L77 9 L69 18" />
                                    @endif
                                </svg>
                            @endif
                            <div class="mx-auto flex size-36 items-center justify-center overflow-hidden rounded-full bg-paper">
                                @if ($step['image'])
                                    <img src="{{ $step['image'] }}" alt="{{ $step['title'] }}" loading="lazy" class="size-full object-cover">
                                @else
                                    <x-site.icon :name="$step['icon'] ?: 'check-badge'" class="size-16 text-brand-dark" />
                                @endif
                            </div>
                            <p class="mt-5 font-display text-4xl font-bold leading-none text-neutral-300">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                            <h3 class="mt-1 text-xl font-semibold">{{ $step['title'] }}</h3>
                            @if ($step['content'])
                                <p class="mx-auto mt-2 max-w-xs text-sm text-neutral-600">{{ $step['content'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Danh mục sản phẩm — băng chuyền nền tối --}}
    @if ($categories->isNotEmpty())
        <section class="bg-ink py-16 lg:py-20">
            <div class="container-site">
                <x-site.section-title :parts="__('site.home.categories')" dark class="mb-10" />
                <div class="relative" data-carousel>
                    <div class="no-scrollbar flex snap-x snap-mandatory gap-6 overflow-x-auto scroll-smooth" data-track>
                        @foreach ($categories as $category)
                            <a href="{{ $category['url'] }}" class="group w-[85%] shrink-0 snap-start sm:w-[calc(50%-12px)] lg:w-[calc(33.333%-16px)]">
                                <div class="aspect-[16/9] overflow-hidden bg-ink-soft">
                                    @if ($category['image'])
                                        <img src="{{ $category['image'] }}" alt="{{ $category['name'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                    @endif
                                </div>
                                <h3 class="mt-4 font-display text-xl font-semibold uppercase text-white group-hover:text-brand-light">{{ $category['name'] }}</h3>
                                @if ($category['description'])
                                    <p class="mt-2 line-clamp-3 text-sm text-neutral-300">{{ $category['description'] }}</p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @if ($categories->count() > 3)
                        <x-site.carousel-buttons />
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- 4. Sản phẩm tiêu biểu — tab theo danh mục (nền xám) --}}
    @if ($showcase)
        <section class="bg-paper py-16 lg:py-20" data-tabs>
            <div class="container-site">
                <x-site.section-title :parts="__('site.home.showcase')" class="mb-8" />
                <div class="no-scrollbar mx-auto mb-10 flex max-w-full justify-start overflow-x-auto sm:justify-center">
                    <div class="flex bg-white" role="tablist">
                        @foreach ($showcase as $key => $tab)
                            <button type="button" role="tab" data-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                    class="shrink-0 px-5 py-3 font-display text-[15px] font-semibold uppercase tracking-wide text-ink transition hover:text-brand aria-selected:bg-ink aria-selected:text-white">
                                {{ $tab['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @foreach ($showcase as $key => $tab)
                    <div data-panel="{{ $key }}" @class(['grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3', 'hidden' => ! $loop->first])>
                        @foreach ($tab['products'] as $product)
                            <a href="{{ $product['url'] }}" class="group block bg-white shadow-sm transition hover:shadow-md">
                                <div class="aspect-[16/9] overflow-hidden bg-neutral-100">
                                    @if ($product['image'])
                                        <img src="{{ $product['image'] }}" alt="{{ $product['alt'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                    @endif
                                </div>
                                <div class="px-3 py-4 text-center">
                                    <h3 class="line-clamp-2 font-sans text-[15px] font-medium text-ink group-hover:text-brand">{{ $product['name'] }}</h3>
                                    <p class="mt-1.5 text-xs text-neutral-500">
                                        {{ $product['code'] }}
                                        @foreach ($product['specs'] as $spec)
                                            <span class="px-1 text-neutral-300">/</span>{{ $spec['name'] }}: {{ $spec['value'] }}
                                        @endforeach
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endforeach
                <div class="mt-10 text-center">
                    <a href="{{ $productsUrl }}" class="inline-flex items-center gap-1 font-display text-[15px] font-semibold uppercase tracking-wide text-ink hover:text-brand">
                        {{ __('site.home.more_products') }} <x-site.icon name="chevron-right" class="size-3.5" />
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Công trình / tin tức — băng chuyền nền tối --}}
    @if ($projects->isNotEmpty())
        <section class="bg-ink-soft py-16 lg:py-20">
            <div class="container-site">
                <x-site.section-title :parts="$projectsTitle" dark class="mb-10" />
                <div class="relative" data-carousel>
                    <div class="no-scrollbar flex snap-x snap-mandatory gap-6 overflow-x-auto scroll-smooth" data-track>
                        @foreach ($projects as $post)
                            <a href="{{ $post['url'] }}" class="group w-[70%] shrink-0 snap-start bg-white sm:w-[calc(50%-12px)] lg:w-[calc(25%-18px)]">
                                <div class="aspect-square overflow-hidden bg-neutral-100">
                                    @if ($post['image'])
                                        <img src="{{ $post['image'] }}" alt="{{ $post['alt'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                    @endif
                                </div>
                                <div class="p-4 text-center">
                                    <h3 class="line-clamp-2 font-sans text-[15px] font-medium text-ink group-hover:text-brand">{{ $post['title'] }}</h3>
                                    <time datetime="{{ $post['date']->toDateString() }}" class="mt-1 block text-xs text-brand">{{ $post['date']->format('d/m/Y') }}</time>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    @if ($projects->count() > 4)
                        <x-site.carousel-buttons />
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Đối tác --}}
    @if ($partners->isNotEmpty())
        <section class="border-t border-white/10 bg-ink py-12">
            <div class="container-site grid items-center gap-8 lg:grid-cols-[220px_1fr]">
                <h2 class="text-center font-display text-3xl font-semibold uppercase leading-tight text-white lg:text-left">
                    {{ __('site.home.partners')[0] }}<br><span class="text-brand-light">{{ __('site.home.partners')[1] }}</span>
                </h2>
                <div class="grid grid-cols-2 items-center gap-6 sm:grid-cols-4">
                    @foreach ($partners as $partner)
                        @php $tag = $partner['url'] ? 'a' : 'div'; @endphp
                        <{{ $tag }} @if ($partner['url']) href="{{ $partner['url'] }}" target="_blank" rel="noopener nofollow" @endif class="flex h-16 items-center justify-center opacity-80 transition hover:opacity-100">
                            @if ($partner['image'])
                                <img src="{{ $partner['image'] }}" alt="{{ $partner['title'] }}" loading="lazy" class="max-h-16 max-w-full object-contain brightness-0 invert">
                            @else
                                <span class="font-display text-xl font-semibold uppercase text-white">{{ $partner['title'] }}</span>
                            @endif
                        </{{ $tag }}>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Khách hàng nói gì --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-paper py-16 lg:py-20">
            <div class="container-site">
                <x-site.section-title :parts="__('site.home.testimonials', ['brand' => $brand])" class="mb-10" />
                <div class="relative" data-carousel>
                    <div class="no-scrollbar flex snap-x snap-mandatory gap-6 overflow-x-auto scroll-smooth" data-track>
                        @foreach ($testimonials as $item)
                            <figure class="flex w-full shrink-0 snap-start flex-col gap-5 bg-white p-6 sm:flex-row lg:w-[calc(50%-12px)] lg:p-8">
                                <figcaption class="shrink-0 text-center sm:w-32">
                                    <div class="mx-auto size-20 overflow-hidden rounded-full bg-paper">
                                        @if ($item['image'])
                                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" class="size-full object-cover">
                                        @else
                                            <div class="flex size-full items-center justify-center font-display text-3xl font-bold text-brand-dark">{{ mb_substr(trim(preg_replace('/^\[[^\]]*\]\s*/u', '', $item['title'])), 0, 1) }}</div>
                                        @endif
                                    </div>
                                    <p class="mt-3 font-semibold text-ink">{{ $item['title'] }}</p>
                                    @if ($item['subtitle'])<p class="text-xs text-neutral-500">{{ $item['subtitle'] }}</p>@endif
                                </figcaption>
                                <blockquote class="relative flex-1 text-sm italic leading-7 text-neutral-600">
                                    <span class="font-display text-5xl leading-none text-neutral-300">“</span>
                                    <p class="-mt-4">{{ $item['content'] }}</p>
                                    <span class="float-right font-display text-5xl leading-none text-neutral-300">”</span>
                                </blockquote>
                            </figure>
                        @endforeach
                    </div>
                    @if ($testimonials->count() > 2)
                        <x-site.carousel-buttons />
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- 8. Vì sao chọn chúng tôi --}}
    @if ($features->isNotEmpty())
        <section class="py-16 lg:py-20">
            <div class="container-site grid grid-cols-2 gap-x-6 gap-y-12 lg:grid-cols-4">
                @foreach ($features as $feature)
                    <div class="text-center">
                        @if ($feature['image'])
                            <img src="{{ $feature['image'] }}" alt="{{ $feature['title'] }}" loading="lazy" class="mx-auto size-20 object-contain">
                        @else
                            <x-site.icon :name="$feature['icon'] ?: 'check-badge'" class="mx-auto size-16 text-neutral-400" />
                        @endif
                        <h3 class="mt-4 font-sans text-lg font-semibold">{{ $feature['title'] }}</h3>
                        @if ($feature['content'])
                            <p class="mx-auto mt-2 max-w-[260px] text-sm text-neutral-600">{{ $feature['content'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 9. Slogan --}}
    @if ($slogan['title'] || $slogan['subtitle'])
        <section @class(['pb-14 text-center', 'pt-14' => $features->isEmpty()])>
            <div class="container-site">
                @if ($slogan['title'])
                    <p class="font-sans text-2xl font-semibold text-ink sm:text-3xl">{!! $highlight($slogan['title']) !!}</p>
                @endif
                @if ($slogan['subtitle'])
                    <p class="mt-1 font-script text-2xl text-ink sm:text-4xl">{{ $slogan['subtitle'] }}</p>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. Banner báo giá (form đầy đủ ở P5) --}}
    <section id="bao-gia" class="relative isolate scroll-mt-24 overflow-hidden bg-ink">
        @if ($quote['image'])
            <img src="{{ $quote['image'] }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink/30 via-ink/70 to-ink/90"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_left,_#24508f,_#10264a_65%)]"></div>
        @endif
        <div class="container-site grid min-h-[420px] items-center py-16 lg:grid-cols-2">
            <div class="lg:col-start-2">
                <h2 class="text-center font-display text-3xl font-semibold uppercase text-white">{{ $quote['title'] ?: __('site.home.quote_title') }}</h2>
                <div class="mt-5 space-y-3 text-[15px] leading-7 text-neutral-100">
                    {!! nl2br(e($quote['text'] ?: __('site.home.quote_text'))) !!}
                </div>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ $quote['contact_url'] }}" class="btn-brand !px-10 !py-3.5 !normal-case !font-sans !text-base !font-medium" data-event="open_quote">{{ __('site.home.quote_button') }}</a>
                    @if ($site['hotline'])
                        <a href="{{ $site['hotline_href'] }}" class="btn-outline-light !py-3.5" data-event="click_call"><x-site.icon name="phone" /> {{ $site['hotline'] }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
