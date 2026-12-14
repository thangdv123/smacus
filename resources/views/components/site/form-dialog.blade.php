@props(['name', 'title', 'intro' => null])
{{-- Popup form (<dialog>): mở bằng nút data-event="open_{name}" (xử lý ở resources/js/app.js). --}}
<dialog id="{{ $name }}-dialog" class="m-auto w-[min(100%-1.5rem,34rem)] max-h-[calc(100dvh-1.5rem)] overflow-y-auto bg-white p-0 shadow-2xl backdrop:bg-ink/70 backdrop:backdrop-blur-[2px]"
        aria-labelledby="{{ $name }}-dialog-title" data-quote-dialog="{{ $name }}">
    <div class="flex items-start justify-between gap-4 bg-ink px-6 py-4 text-white">
        <div>
            <p id="{{ $name }}-dialog-title" class="font-display text-2xl font-semibold uppercase">{{ $title }}</p>
            @if ($intro)<p class="text-sm text-neutral-300">{{ $intro }}</p>@endif
        </div>
        <button type="button" class="-mr-2 p-2 text-neutral-300 hover:text-white" data-quote-close aria-label="{{ __('site.close') }}"><x-site.icon name="x" class="size-6" /></button>
    </div>
    <div class="p-6">
        {{ $slot }}
    </div>
</dialog>
