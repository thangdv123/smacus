{{-- Chi tiết bài viết: ảnh bìa, tiêu đề, ngày, nội dung; sản phẩm trong bài; bài liên quan; sidebar. --}}
<x-layouts.site :seo="$seo ?? []" :title="$title" :description="$metaDescription" :alternates="$alternates">
    <x-site.breadcrumb :items="$breadcrumbs" />

    <div class="container-site grid gap-12 py-10 lg:grid-cols-[1fr_340px] lg:py-14">
        <article class="min-w-0">
            @if ($post['image_large'])
                <img src="{{ $post['image_large'] }}" alt="{{ $post['alt'] }}" class="aspect-[16/9] w-full object-cover" fetchpriority="high">
            @endif
            <h1 class="mt-6 font-sans text-2xl font-semibold leading-snug text-ink sm:text-3xl">{{ $post['title'] }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-x-4 text-sm text-neutral-500">
                <time datetime="{{ $post['date']->toDateString() }}" class="inline-flex items-center gap-1.5"><x-site.icon name="clock" class="size-4 text-accent" /> {{ $post['date']->format('d/m/Y') }}</time>
                @if ($post['category'])
                    <a href="{{ $post['category']['url'] }}" class="text-accent hover:underline">{{ $post['category']['name'] }}</a>
                @endif
            </p>

            @if ($lead)
                <p class="mt-6 border-l-4 border-brand bg-paper px-5 py-4 text-base font-medium leading-7 text-ink">{{ $lead }}</p>
            @endif

            <div class="rich-content mt-6 max-w-none text-[15px] text-neutral-700">{!! $content !!}</div>

            @if ($products->isNotEmpty())
                <section class="mt-14">
                    <x-site.section-title :parts="__('site.news.products')" class="mb-6 !text-left !text-2xl" />
                    <div class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-site.product-card :product="$product" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($related->isNotEmpty())
                <section class="mt-14 border-t border-neutral-200 pt-10">
                    <x-site.section-title :parts="__('site.news.related')" class="mb-6 !text-left !text-2xl" />
                    <div class="grid gap-6 sm:grid-cols-3">
                        @foreach ($related as $item)
                            <a href="{{ $item['url'] }}" class="group block">
                                <span class="block aspect-[16/10] overflow-hidden bg-neutral-100">
                                    @if ($item['image'])<img src="{{ $item['image'] }}" alt="{{ $item['alt'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">@endif
                                </span>
                                <span class="mt-3 line-clamp-2 block font-semibold leading-snug text-ink group-hover:text-accent">{{ $item['title'] }}</span>
                                <time datetime="{{ $item['date']->toDateString() }}" class="mt-1 block text-xs text-neutral-500">{{ $item['date']->format('d/m/Y') }}</time>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </article>

        @include('site.news._sidebar')
    </div>
</x-layouts.site>
