{{-- Tất cả sản phẩm / một danh mục: sidebar danh mục bên trái, lưới sản phẩm bên phải (như bản tham khảo). --}}
<x-layouts.site :seo="$seo ?? []" :title="$title" :description="$metaDescription ?? null" :alternates="$alternates">
    <x-site.breadcrumb :items="$breadcrumbs" />

    <div class="container-site grid gap-10 py-10 lg:grid-cols-[260px_1fr] lg:py-14">
        {{-- Sidebar: trên điện thoại gập lại thành 1 nút --}}
        <aside class="lg:order-first">
            <details class="group lg:hidden">
                <summary class="flex cursor-pointer list-none items-center justify-between border border-neutral-300 px-4 py-3 font-display text-lg font-semibold uppercase [&::-webkit-details-marker]:hidden">
                    {{ __('site.products.categories') }}
                    <x-site.icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                </summary>
                <div class="mt-2"><x-site.sidebar-tree :items="$sidebar" /></div>
            </details>
            <div class="hidden lg:block">
                <h2 class="mb-4 font-display text-2xl font-semibold uppercase text-ink">{{ __('site.products.categories') }}</h2>
                <x-site.sidebar-tree :items="$sidebar" />
            </div>
        </aside>

        <section>
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-sans text-2xl font-normal text-ink sm:text-3xl">{{ $heading }}</h1>
                    <p class="mt-1 text-sm text-neutral-500">{{ __('site.products.count', ['count' => $products->total()]) }}</p>
                </div>
                @if ($products->total() > 1)
                    <form method="get" class="flex items-center gap-2 text-sm" data-auto-submit>
                        <label for="sort" class="text-neutral-500">{{ __('site.products.sort') }}</label>
                        <select id="sort" name="sort" class="border border-neutral-300 bg-white px-3 py-2 pr-8 text-sm focus:border-brand focus:outline-none">
                            @foreach (__('site.products.sorts') as $value => $label)
                                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn-brand !px-3 !py-2">OK</button></noscript>
                    </form>
                @endif
            </div>

            @if ($description && $products->onFirstPage())
                <div class="rich-content mb-8 max-w-none text-[15px] text-neutral-700">{!! $description !!}</div>
            @endif

            @if ($products->isEmpty())
                <p class="border border-dashed border-neutral-300 px-6 py-12 text-center text-neutral-500">{{ __('site.products.empty') }}</p>
            @else
                <div class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-site.product-card :product="$product" />
                    @endforeach
                </div>
                <x-site.pagination :paginator="$products" />
            @endif

            @if (! empty($faqs) && $faqs->isNotEmpty() && $products->onFirstPage())
                <section class="mt-14">
                    <x-site.section-title :parts="__('site.faq_title')" class="mb-6 !text-left" />
                    <x-site.faq-list :faqs="$faqs" />
                </section>
            @endif
        </section>
    </div>
</x-layouts.site>
