{{-- Trang cảm ơn sau khi gửi yêu cầu báo giá (khi trình duyệt không chạy JavaScript). Không index. --}}
<x-layouts.site :title="__('site.quote_form.thanks_title')" :alternates="$alternates" :quote-banner="false" :noindex="true">
    <section class="container-site flex min-h-[50vh] flex-col items-center justify-center py-20 text-center">
        <div class="flex size-20 items-center justify-center rounded-full bg-brand/10 text-accent">
            <x-site.icon name="check-badge" class="size-12" />
        </div>
        <h1 class="mt-6 font-display text-4xl font-semibold uppercase text-ink">{{ __('site.quote_form.thanks_title') }}</h1>
        <p class="mt-3 max-w-xl text-base text-neutral-600">{{ __('site.quote_form.thanks_text') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/'.app()->getLocale()) }}" class="btn-brand">{{ __('site.quote_form.back_home') }}</a>
            <a href="{{ \App\Support\PublicUrl::path('products_index', app()->getLocale()) }}" class="inline-flex items-center gap-2 border border-ink px-5 py-3 font-display text-[15px] font-semibold uppercase tracking-wide text-ink hover:bg-ink hover:text-white">{{ __('site.quote_form.view_products') }}</a>
        </div>
        @if ($site['hotline'])
            <p class="mt-8 text-sm text-neutral-500"><a href="{{ $site['hotline_href'] }}" class="text-accent-dark hover:underline" data-event="click_call">{{ $site['hotline'] }}</a></p>
        @endif
    </section>
    {{-- Sự kiện GA4 cho trường hợp gửi không qua JavaScript --}}
    <script>window.dataLayer = window.dataLayer || []; window.dataLayer.push({ event: 'submit_quote' }); if (window.gtag) window.gtag('event', 'submit_quote', { method: 'page' });</script>
</x-layouts.site>