@props(['faqs'])
{{-- Câu hỏi thường gặp: mở/đóng bằng <details>, câu hỏi là H3 (dễ trích dẫn cho Google / AI) --}}
<div {{ $attributes->merge(['class' => 'divide-y divide-neutral-200 border-y border-neutral-200']) }}>
    @foreach ($faqs as $faq)
        <details class="group" @if ($loop->first) open @endif>
            <summary class="flex cursor-pointer list-none items-start justify-between gap-4 py-4 [&::-webkit-details-marker]:hidden">
                <h3 class="font-sans text-base font-semibold text-ink group-open:text-accent-dark">{{ $faq['question'] }}</h3>
                <x-site.icon name="chevron-down" class="mt-1 size-4 shrink-0 text-neutral-500 transition group-open:rotate-180" />
            </summary>
            <div class="pb-5 text-[15px] leading-7 text-neutral-700">{!! nl2br(e($faq['answer'])) !!}</div>
        </details>
    @endforeach
</div>
@if ($faqSchema = \App\Support\Seo::faq(collect($faqs)))
    @push('jsonld')
        {{ \App\Support\Seo::jsonLd($faqSchema) }}
    @endpush
@endif
