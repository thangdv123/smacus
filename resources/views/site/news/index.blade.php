{{-- Tin tức / chuyên mục: danh sách bài bên trái, sidebar bên phải (như bản tham khảo). --}}
<x-layouts.site :seo="$seo ?? []" :title="$title" :description="$metaDescription ?? null" :alternates="$alternates">
    <x-site.breadcrumb :items="$breadcrumbs" />

    <div class="container-site grid gap-12 py-10 lg:grid-cols-[1fr_340px] lg:py-14">
        <section>
            <h1 class="font-sans text-2xl font-normal text-ink sm:text-3xl">{{ $heading }}</h1>
            @if ($description && $posts->onFirstPage())
                <p class="mt-3 max-w-3xl text-[15px] leading-7 text-neutral-600">{{ $description }}</p>
            @endif

            @if ($posts->isEmpty())
                <p class="mt-8 border border-dashed border-neutral-300 px-6 py-12 text-center text-neutral-500">{{ __('site.news.empty') }}</p>
            @else
                <div class="mt-8 space-y-12">
                    @foreach ($posts as $post)
                        <x-site.post-card :post="$post" />
                    @endforeach
                </div>
                <x-site.pagination :paginator="$posts" />
            @endif
        </section>

        @include('site.news._sidebar')
    </div>
</x-layouts.site>
