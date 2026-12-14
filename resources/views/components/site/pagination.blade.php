@props(['paginator'])
{{-- Phân trang gọn: ‹ 1 … 4 5 6 … 12 › --}}
@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
        $item = 'flex size-10 items-center justify-center border text-sm transition';
    @endphp
    <nav class="mt-12 flex flex-wrap justify-center gap-2" aria-label="{{ __('site.pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span class="{{ $item }} border-neutral-200 text-neutral-300" aria-hidden="true"><x-site.icon name="chevron-left" class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $item }} border-neutral-300 hover:border-brand hover:text-accent" aria-label="{{ __('site.pagination.prev') }}"><x-site.icon name="chevron-left" class="size-4" /></a>
        @endif

        @foreach ($pages as $i => $page)
            @if ($i > 0 && $page - $pages[$i - 1] > 1)
                <span class="{{ $item }} border-transparent text-neutral-400">…</span>
            @endif
            @if ($page === $current)
                <span class="{{ $item }} border-brand bg-brand font-semibold text-on-brand" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="{{ $item }} border-neutral-300 hover:border-brand hover:text-accent">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $item }} border-neutral-300 hover:border-brand hover:text-accent" aria-label="{{ __('site.pagination.next') }}"><x-site.icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="{{ $item }} border-neutral-200 text-neutral-300" aria-hidden="true"><x-site.icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif
