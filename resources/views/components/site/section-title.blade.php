@props(['parts', 'dark' => false])
{{-- Tiêu đề section 2 màu: [chữ nhấn, chữ thường] --}}
<h2 {{ $attributes->merge(['class' => 'section-title text-center']) }}>
    <span @class(['text-brand-light' => $dark, 'text-accent' => ! $dark])>{{ $parts[0] }}</span>
    <span @class(['text-white' => $dark, 'text-ink' => ! $dark])>{{ $parts[1] }}</span>
</h2>
