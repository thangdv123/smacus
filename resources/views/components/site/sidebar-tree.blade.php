@props(['items', 'depth' => 0])
{{-- Cây danh mục ở sidebar (tối đa 3 cấp). Mục có con: nút mở/đóng; mục đang xem tô màu. --}}
<ul @class(['border-t border-neutral-200' => $depth === 0, 'pb-2 pl-4' => $depth > 0])>
    @foreach ($items as $item)
        <li @class(['border-b border-neutral-200' => $depth === 0])>
            @if ($item['children'])
                <details class="group" @if ($item['open']) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between [&::-webkit-details-marker]:hidden">
                        <a href="{{ $item['url'] }}" @class(['flex flex-1 items-center gap-2 py-3 text-[15px] hover:text-accent', 'font-semibold text-accent' => $item['current'], 'text-neutral-700' => ! $item['current']])>
                            <x-site.icon name="chevron-right" class="size-3 text-neutral-400" /> {{ $item['name'] }}
                        </a>
                        <x-site.icon name="chevron-down" class="size-4 text-neutral-500 transition group-open:rotate-180" />
                    </summary>
                    <x-site.sidebar-tree :items="$item['children']" :depth="$depth + 1" />
                </details>
            @else
                <a href="{{ $item['url'] }}" @class(['flex items-center gap-2 text-[15px] hover:text-accent', 'py-3' => $depth === 0, 'py-1.5' => $depth > 0, 'font-semibold text-accent' => $item['current'], 'text-neutral-700' => ! $item['current']])>
                    <x-site.icon name="chevron-right" class="size-3 text-neutral-400" /> {{ $item['name'] }}
                </a>
            @endif
        </li>
    @endforeach
</ul>
