@props(['post', 'heading' => 'h2'])
{{-- Bài viết dạng danh sách: ảnh lớn + nhãn ngày, tiêu đề, tóm tắt (như bản tham khảo) --}}
<article {{ $attributes->merge(['class' => 'group']) }}>
    <a href="{{ $post['url'] }}" class="relative block aspect-[16/9] overflow-hidden bg-neutral-100">
        @if ($post['image_large'])
            <img src="{{ $post['image_large'] }}" alt="{{ $post['alt'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @endif
        <time datetime="{{ $post['date']->toDateString() }}" class="absolute top-5 left-0 bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand">
            {{ $post['date']->format('d/m/Y') }}
        </time>
    </a>
    <{{ $heading }} class="mt-5 font-sans text-xl font-semibold leading-snug text-ink sm:text-2xl">
        <a href="{{ $post['url'] }}" class="hover:text-accent">{{ $post['title'] }}</a>
    </{{ $heading }}>
    @if ($post['category'])
        <a href="{{ $post['category']['url'] }}" class="mt-1 inline-block text-sm text-accent hover:underline">{{ $post['category']['name'] }}</a>
    @endif
    @if ($post['excerpt'])
        <p class="mt-3 line-clamp-3 text-[15px] leading-7 text-neutral-600">{{ $post['excerpt'] }}</p>
    @endif
</article>
