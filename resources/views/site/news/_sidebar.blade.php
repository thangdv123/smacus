{{-- Sidebar tin tức (bên phải, như bản tham khảo): chuyên mục + bài mới --}}
<aside class="space-y-10">
    @if ($sidebar['categories'])
        <div>
            <x-site.section-title :parts="__('site.news.categories')" class="mb-4 !text-left !text-2xl" />
            <x-site.sidebar-tree :items="$sidebar['categories']" />
        </div>
    @endif
    @if ($sidebar['latest']->isNotEmpty())
        <div>
            <x-site.section-title :parts="__('site.news.latest')" class="mb-4 !text-left !text-2xl" />
            <ul class="space-y-4">
                @foreach ($sidebar['latest'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="group flex gap-4">
                            <span class="aspect-[16/10] w-24 shrink-0 overflow-hidden bg-neutral-100">
                                @if ($item['image'])<img src="{{ $item['image'] }}" alt="" loading="lazy" class="size-full object-cover">@endif
                            </span>
                            <span>
                                <span class="line-clamp-2 text-sm font-semibold leading-snug text-ink group-hover:text-accent">{{ $item['title'] }}</span>
                                <time datetime="{{ $item['date']->toDateString() }}" class="mt-1 block text-xs text-neutral-500">{{ $item['date']->format('d/m/Y') }}</time>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</aside>
