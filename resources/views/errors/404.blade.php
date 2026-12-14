@php
    // Trang 404 song ngữ: lấy ngôn ngữ theo /vi hoặc /en ở đầu đường dẫn.
    $code = request()->segment(1) === 'en' ? 'en' : 'vi';
    app()->setLocale($code);
@endphp
<x-layouts.site :title="__('site.not_found.title')" :noindex="true">
    <section class="container-site flex min-h-[50vh] flex-col items-center justify-center py-20 text-center">
        <p class="font-display text-8xl font-bold text-accent">404</p>
        <h1 class="mt-2 text-3xl font-semibold uppercase">{{ __('site.not_found.title') }}</h1>
        <p class="mt-3 text-neutral-600">{{ __('site.not_found.text') }}</p>
        <a href="{{ url('/'.$code) }}" class="btn-brand mt-8">{{ __('site.not_found.back') }}</a>
    </section>
</x-layouts.site>
