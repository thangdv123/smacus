@props(['items' => []])
{{-- Thanh breadcrumb nền xám nhạt (như bản tham khảo). Mục cuối = trang đang xem. --}}
<nav class="bg-paper" aria-label="Breadcrumb">
    <ol class="container-site flex flex-wrap items-center gap-x-2 gap-y-1 py-3 text-sm text-neutral-600">
        <li><a href="{{ url('/'.app()->getLocale()) }}" class="hover:text-accent">{{ __('site.breadcrumb_home') }}</a></li>
        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                <span class="text-neutral-400">/</span>
                @if (! empty($item['url']) && ! $loop->last)
                    <a href="{{ $item['url'] }}" class="hover:text-accent">{{ $item['label'] }}</a>
                @else
                    <span class="text-accent" aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@push('jsonld')
    {{ \App\Support\Seo::jsonLd(\App\Support\Seo::breadcrumbs($items, app()->getLocale())) }}
@endpush
