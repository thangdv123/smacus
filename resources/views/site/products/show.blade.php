{{-- Chi tiết sản phẩm: gallery + thông tin + nút báo giá; tab Mô tả / Thông số / FAQ / Tài liệu; sản phẩm liên quan. --}}
<x-layouts.site :seo="$seo ?? []" :title="$title" :description="$metaDescription" :alternates="$alternates">
    <x-site.breadcrumb :items="$breadcrumbs" />

    <section class="bg-paper/60 py-10 lg:py-14">
        <div class="container-site grid gap-10 lg:grid-cols-2">
            {{-- Gallery: ảnh lớn + hàng ảnh nhỏ (bấm để đổi) --}}
            <div data-gallery>
                <div class="relative aspect-[4/3] overflow-hidden bg-white">
                    @if ($images->isNotEmpty())
                        <img src="{{ $images[0]['large'] }}" alt="{{ $images[0]['alt'] }}" class="size-full object-contain" data-gallery-main fetchpriority="high">
                        @if ($images->count() > 1)
                            <button type="button" data-gallery-prev aria-label="‹" class="absolute top-1/2 left-2 flex size-10 -translate-y-1/2 items-center justify-center bg-white/80 text-ink shadow hover:bg-brand hover:text-on-brand"><x-site.icon name="chevron-left" class="size-5" /></button>
                            <button type="button" data-gallery-next aria-label="›" class="absolute top-1/2 right-2 flex size-10 -translate-y-1/2 items-center justify-center bg-white/80 text-ink shadow hover:bg-brand hover:text-on-brand"><x-site.icon name="chevron-right" class="size-5" /></button>
                        @endif
                    @else
                        <div class="flex size-full items-center justify-center text-neutral-300"><x-site.icon name="photo" class="size-16" /></div>
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="no-scrollbar mt-4 flex gap-3 overflow-x-auto" aria-label="{{ __('site.products.gallery') }}">
                        @foreach ($images as $image)
                            <button type="button" data-gallery-thumb="{{ $loop->index }}" data-src="{{ $image['large'] }}" data-alt="{{ $image['alt'] }}"
                                    @class(['size-20 shrink-0 overflow-hidden border-2 bg-white sm:size-24', 'border-brand' => $loop->first, 'border-transparent hover:border-neutral-300' => ! $loop->first])>
                                <img src="{{ $image['thumb'] }}" alt="" loading="lazy" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Thông tin --}}
            <div>
                <h1 class="font-sans text-2xl font-semibold leading-snug text-ink sm:text-3xl">{{ $name }}</h1>
                <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm text-neutral-600">
                    <div><dt class="inline">{{ __('site.products.code') }}:</dt> <dd class="inline font-semibold text-ink">{{ $product->code }}</dd></div>
                    @if ($category)
                        <div><dt class="inline">{{ __('site.products.category') }}:</dt> <dd class="inline"><a href="{{ $category['url'] }}" class="text-accent hover:underline">{{ $category['name'] }}</a></dd></div>
                    @endif
                </dl>

                @if ($shortDescription)
                    <p class="mt-5 text-[15px] leading-7 text-neutral-700">{!! nl2br(e($shortDescription)) !!}</p>
                @endif

                @if ($specs->isNotEmpty())
                    <ul class="mt-5 space-y-1.5 text-sm">
                        @foreach ($specs->take(6) as $spec)
                            <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand"></span><span><strong class="font-semibold text-ink">{{ $spec['name'] }}:</strong> {{ $spec['value'] }}</span></li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-8 grid gap-3 sm:grid-cols-2">
                    <a href="#bao-gia" class="flex flex-col items-center justify-center bg-brand px-4 py-3 text-center text-on-brand transition hover:bg-brand-dark"
                       data-event="open_quote" data-product-id="{{ $product->id }}" data-product-name="{{ $product->code }} — {{ $name }}">
                        <span class="font-display text-lg font-semibold uppercase tracking-wide">{{ __('site.get_quote') }}</span>
                        <span class="text-xs text-on-brand/80">{{ __('site.products.quote') }}</span>
                    </a>
                    @if ($site['hotline'])
                        <a href="{{ $site['hotline_href'] }}" class="flex flex-col items-center justify-center bg-neutral-200 px-4 py-3 text-center text-ink transition hover:bg-neutral-300" data-event="click_call">
                            <span class="font-display text-lg font-semibold uppercase tracking-wide">{{ __('site.products.advice') }}</span>
                            <span class="text-xs text-neutral-600">{{ $site['hotline'] }}</span>
                        </a>
                    @endif
                </div>
                {{-- Xin mẫu (form tiếng Anh, CLAUDE.md mục 8) --}}
                @if (app()->getLocale() === 'en')
                    <a href="#sample-dialog" class="mt-3 flex items-center justify-center gap-2 border border-brand-dark px-4 py-2.5 font-display text-base font-semibold uppercase tracking-wide text-accent-dark transition hover:bg-brand-dark hover:text-on-brand"
                       data-event="open_sample" data-product-id="{{ $product->id }}" data-product-name="{{ $product->code }} — {{ $name }}">
                        <x-site.icon name="check-badge" class="size-5" /> {{ __('site.lead_forms.sample.open') }}
                    </a>
                @endif
                @if ($site['zalo_href'] || $site['whatsapp_href'])
                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        @if ($site['zalo_href'])<a href="{{ $site['zalo_href'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-accent-dark hover:underline" data-event="click_zalo"><x-site.icon name="chat" class="size-4" /> Zalo</a>@endif
                        @if ($site['whatsapp_href'])<a href="{{ $site['whatsapp_href'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-accent-dark hover:underline" data-event="click_whatsapp"><x-site.icon name="chat" class="size-4" /> WhatsApp</a>@endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Tab nội dung --}}
    @php
        $tabs = array_filter([
            'description' => __('site.products.description'),
            'specs' => $specs->isNotEmpty() ? __('site.products.specs') : null,
            'faq' => $faqs->isNotEmpty() ? __('site.products.faq') : null,
            'documents' => $documents->isNotEmpty() ? __('site.products.documents') : null,
        ]);
    @endphp
    <section class="py-12 lg:py-16" data-tabs>
        <div class="container-site">
            <div class="no-scrollbar flex overflow-x-auto bg-neutral-200" role="tablist">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" data-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            class="shrink-0 px-6 py-4 font-display text-base font-semibold uppercase tracking-wide text-neutral-500 transition hover:text-ink aria-selected:bg-brand aria-selected:text-on-brand sm:text-lg">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="pt-8">
                <div data-panel="description" class="rich-content max-w-none text-[15px] text-neutral-700">
                    @if ($description)
                        {!! $description !!}
                    @else
                        <p class="text-neutral-500">{{ __('site.products.no_description') }}</p>
                    @endif
                </div>

                @if ($specs->isNotEmpty())
                    <div data-panel="specs" class="hidden">
                        <h2 class="sr-only">{{ __('site.products.specs') }}</h2>
                        <table class="w-full max-w-3xl border-collapse text-[15px]">
                            <tbody>
                                <tr class="border border-neutral-200 bg-paper"><th scope="row" class="w-2/5 px-4 py-3 text-left font-semibold text-ink">{{ __('site.products.code') }}</th><td class="px-4 py-3">{{ $product->code }}</td></tr>
                                @foreach ($specs as $spec)
                                    <tr @class(['border border-neutral-200', 'bg-paper' => $loop->odd])>
                                        <th scope="row" class="px-4 py-3 text-left font-semibold text-ink">{{ $spec['name'] }}</th>
                                        <td class="px-4 py-3 text-neutral-700">{{ $spec['value'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($faqs->isNotEmpty())
                    <div data-panel="faq" class="hidden max-w-4xl">
                        <h2 class="sr-only">{{ __('site.products.faq') }}</h2>
                        <x-site.faq-list :faqs="$faqs" />
                    </div>
                @endif

                @if ($documents->isNotEmpty())
                    <div data-panel="documents" class="hidden">
                        <h2 class="sr-only">{{ __('site.products.documents') }}</h2>
                        <ul class="grid max-w-3xl gap-3 sm:grid-cols-2">
                            @foreach ($documents as $document)
                                <li>
                                    <a href="{{ $document->downloadUrl() }}" class="flex items-center gap-4 border border-neutral-200 p-4 transition hover:border-brand" data-event="download_catalog">
                                        <span class="flex size-12 shrink-0 items-center justify-center bg-paper text-accent-dark"><x-site.icon name="doc" class="size-6" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-medium text-ink">{{ $document->title }}</span>
                                            <span class="text-xs text-neutral-500">{{ __('site.products.document_types')[$document->type] ?? $document->type }} · PDF · {{ $document->media->humanSize() }}</span>
                                        </span>
                                        <span class="text-sm font-medium text-accent">{{ __('site.products.download') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Sản phẩm liên quan --}}
    @if ($related->isNotEmpty())
        <section class="border-t border-neutral-200 py-12 lg:py-16">
            <div class="container-site">
                <x-site.section-title :parts="__('site.products.related')" class="mb-8 !text-left" />
                <div class="relative" data-carousel>
                    <div class="no-scrollbar flex snap-x snap-mandatory gap-6 overflow-x-auto scroll-smooth" data-track>
                        @foreach ($related as $item)
                            <x-site.product-card :product="$item" class="w-[70%] shrink-0 snap-start sm:w-[calc(50%-12px)] lg:w-[calc(25%-18px)]" />
                        @endforeach
                    </div>
                    @if ($related->count() > 4)
                        <x-site.carousel-buttons />
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if (app()->getLocale() === 'en')
        <x-site.form-dialog name="sample" :title="__('site.lead_forms.sample.title')" :intro="__('site.lead_forms.sample.intro')">
            <x-site.lead-form form="sample" id="sample-popup" :product-id="$product->id" :product-name="$product->code.' — '.$name" />
        </x-site.form-dialog>
    @endif
</x-layouts.site>
