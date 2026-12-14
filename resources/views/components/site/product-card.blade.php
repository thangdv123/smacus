@props(['product'])
<a href="{{ $product['url'] }}" {{ $attributes->merge(['class' => 'group block bg-white shadow-sm transition hover:shadow-md']) }}>
    <div class="aspect-[4/3] overflow-hidden bg-neutral-100">
        @if ($product['image'])
            <img src="{{ $product['image'] }}" alt="{{ $product['alt'] }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center text-neutral-300"><x-site.icon name="photo" class="size-12" /></div>
        @endif
    </div>
    <div class="px-3 py-4 text-center">
        <h3 class="line-clamp-2 font-sans text-[15px] font-medium text-ink group-hover:text-accent">{{ $product['name'] }}</h3>
        <p class="mt-1.5 text-xs text-neutral-500">
            {{ $product['code'] }}
            @foreach ($product['specs'] as $spec)
                <span class="px-1 text-neutral-300">/</span>{{ $spec['name'] }}: {{ $spec['value'] }}
            @endforeach
        </p>
    </div>
</a>
