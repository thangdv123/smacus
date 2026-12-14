{{-- Trang tĩnh (Giới thiệu, Liên hệ, OEM…): tiêu đề, nội dung, FAQ của trang. Trang Liên hệ có thêm khung thông tin. --}}
<x-layouts.site :seo="$seo ?? []" :title="$title" :description="$metaDescription" :alternates="$alternates" :quote-banner="! $isContact && ! $leadForm">
    <x-site.breadcrumb :items="$breadcrumbs" />

    <div @class(['container-site py-10 lg:py-14', 'grid gap-12 lg:grid-cols-[1fr_360px]' => $isContact])>
        <article class="min-w-0">
            <h1 class="font-display text-3xl font-semibold uppercase text-ink sm:text-4xl">{{ $heading }}</h1>
            @if ($content)
                <div class="rich-content mt-6 max-w-none text-[15px] text-neutral-700">{!! $content !!}</div>
            @endif

            @if ($isContact)
                {{-- Trang Liên hệ: form yêu cầu báo giá ngay trong trang --}}
                <section id="bao-gia" class="mt-10 scroll-mt-28 border border-neutral-200 p-6 sm:p-8">
                    <h2 class="font-display text-2xl font-semibold uppercase text-ink">{{ __('site.quote_form.title') }}</h2>
                    <p class="mt-1 mb-6 text-sm text-neutral-600">{{ __('site.quote_form.intro') }}</p>
                    <x-site.quote-form id="quote-contact" />
                </section>
            @endif

            @if ($leadForm)
                {{-- Form riêng của trang: đăng ký đại lý / RFQ xuất khẩu / OEM --}}
                <section id="form" class="mt-10 scroll-mt-28 border border-neutral-200 p-6 sm:p-8">
                    <h2 class="font-display text-2xl font-semibold uppercase text-ink">{{ __('site.lead_forms.'.$leadForm.'.title') }}</h2>
                    <p class="mt-1 mb-6 text-sm text-neutral-600">{{ __('site.lead_forms.'.$leadForm.'.intro') }}</p>
                    <x-site.lead-form :form="$leadForm" />
                </section>
            @endif

            @if ($faqs->isNotEmpty())
                <section class="mt-14">
                    <x-site.section-title :parts="__('site.faq_title')" class="mb-6 !text-left" />
                    <x-site.faq-list :faqs="$faqs" class="max-w-4xl" />
                </section>
            @endif
        </article>

        @if ($isContact)
            <aside class="h-fit bg-ink p-8 text-sm text-neutral-200">
                <h2 class="mb-5 font-display text-2xl font-semibold uppercase text-white">{{ __('site.contact_info') }}</h2>
                <p class="mb-4 font-semibold text-white">{{ $site['name'] }}</p>
                <ul class="space-y-3">
                    @if ($site['address'])<li class="flex gap-3"><x-site.icon name="pin" class="mt-0.5 size-5 shrink-0 text-brand-light" /> <span>{!! nl2br(e($site['address'])) !!}</span></li>@endif
                    @if ($site['tax_code'])<li class="flex gap-3"><x-site.icon name="id-card" class="mt-0.5 size-5 shrink-0 text-brand-light" /> <span>{{ __('site.tax_code') }}: {{ $site['tax_code'] }}</span></li>@endif
                    @if ($site['hotline'])<li class="flex gap-3"><x-site.icon name="phone" class="mt-0.5 size-5 shrink-0 text-brand-light" /> <a href="{{ $site['hotline_href'] }}" class="hover:text-white" data-event="click_call">{{ $site['hotline'] }}</a></li>@endif
                    @if ($site['email'])<li class="flex gap-3"><x-site.icon name="mail" class="mt-0.5 size-5 shrink-0 text-brand-light" /> <a href="mailto:{{ $site['email'] }}" class="hover:text-white">{{ $site['email'] }}</a></li>@endif
                    @if ($site['working_hours'])<li class="flex gap-3"><x-site.icon name="clock" class="mt-0.5 size-5 shrink-0 text-brand-light" /> {{ $site['working_hours'] }}</li>@endif
                </ul>
                <a href="#bao-gia" class="btn-brand mt-8 w-full">{{ __('site.get_quote') }}</a>
            </aside>
        @endif
    </div>
</x-layouts.site>
