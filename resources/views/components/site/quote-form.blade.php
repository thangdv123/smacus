@props(['id' => 'quote', 'productId' => null, 'productName' => null])
{{--
    Form yêu cầu báo giá dùng chung (trang chủ, trang Liên hệ, popup). CLAUDE.md mục 8a.
    Có JavaScript: gửi bằng fetch, hiện lời cảm ơn tại chỗ. Không có JavaScript: POST thường → trang cảm ơn.
    Ô ẩn (nguồn, UTM, gclid, sản phẩm) do resources/js/app.js điền.
--}}
@php
    $locale = app()->getLocale();
    $input = 'mt-1 block w-full border border-neutral-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-neutral-400 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none aria-invalid:border-red-500';
    $label = 'block text-sm font-medium text-ink';
    $error = 'mt-1 text-sm text-red-600';
@endphp
<div {{ $attributes->merge(['class' => 'relative']) }} data-quote-wrapper>
    <form method="post" action="{{ \App\Support\PublicUrl::path('quote_submit', $locale) }}" class="space-y-4" data-quote-form novalidate>
        @csrf
        <input type="hidden" name="ts" value="{{ \App\Http\Controllers\Site\QuoteController::timestamp() }}">
        <input type="hidden" name="product_id" value="{{ $productId }}" data-quote-product-id>
        @foreach (['source_url', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid'] as $hidden)
            <input type="hidden" name="{{ $hidden }}" data-attr="{{ $hidden }}">
        @endforeach
        {{-- Ô bẫy chống spam: người thật không thấy --}}
        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            <label for="{{ $id }}-fax">Fax</label>
            <input type="text" id="{{ $id }}-fax" name="{{ \App\Http\Controllers\Site\QuoteController::HONEYPOT }}" tabindex="-1" autocomplete="off">
        </div>

        <p @class(['bg-paper px-3 py-2 text-sm text-ink', 'hidden' => ! $productName]) data-quote-product>
            {{ __('site.quote_form.product') }}: <strong data-quote-product-name>{{ $productName }}</strong>
        </p>

        <div>
            <label for="{{ $id }}-name" class="{{ $label }}">{{ __('site.quote_form.name') }} <span class="text-red-600" title="{{ __('site.quote_form.required_note') }}">*</span></label>
            <input type="text" id="{{ $id }}-name" name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name" class="{{ $input }}"
                   @error('name') aria-invalid="true" @enderror>
            <p class="{{ $error }}" data-error-for="name">@error('name'){{ $message }}@enderror</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $id }}-phone" class="{{ $label }}">{{ __('site.quote_form.phone') }} <span class="text-red-600" title="{{ __('site.quote_form.required_note') }}">*</span></label>
                <input type="tel" id="{{ $id }}-phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel"
                       placeholder="{{ $locale === 'vi' ? '0901 234 567' : '+1 555 123 4567' }}" class="{{ $input }}" @error('phone') aria-invalid="true" @enderror>
                <p class="{{ $error }}" data-error-for="phone">@error('phone'){{ $message }}@enderror</p>
            </div>
            <div>
                <label for="{{ $id }}-email" class="{{ $label }}">{{ __('site.quote_form.email') }}</label>
                <input type="email" id="{{ $id }}-email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email" class="{{ $input }}"
                       @error('email') aria-invalid="true" @enderror>
                <p class="{{ $error }}" data-error-for="email">@error('email'){{ $message }}@enderror</p>
            </div>
        </div>
        <div>
            <label for="{{ $id }}-message" class="{{ $label }}">{{ __('site.quote_form.message') }}</label>
            <textarea id="{{ $id }}-message" name="message" rows="3" maxlength="3000" placeholder="{{ __('site.quote_form.message_placeholder') }}" class="{{ $input }}">{{ old('message') }}</textarea>
            <p class="{{ $error }}" data-error-for="message">@error('message'){{ $message }}@enderror</p>
        </div>
        <p class="{{ $error }}" data-error-for="form" role="alert">@error('form'){{ $message }}@enderror</p>

        <button type="submit" class="btn-brand w-full !py-3.5 !text-base" data-quote-submit
                data-label="{{ __('site.quote_form.submit') }}" data-sending="{{ __('site.quote_form.sending') }}">
            {{ __('site.quote_form.submit') }}
        </button>
    </form>

    {{-- Lời cảm ơn (hiện sau khi gửi thành công bằng JavaScript) --}}
    <div class="hidden py-8 text-center" data-quote-success role="status" tabindex="-1">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand/10 text-accent">
            <x-site.icon name="check-badge" class="size-9" />
        </div>
        <p class="mt-4 font-display text-2xl font-semibold uppercase text-ink">{{ __('site.quote_form.thanks_title') }}</p>
        <p class="mt-2 text-[15px] text-neutral-600" data-quote-success-text>{{ __('site.quote_form.thanks_text') }}</p>
    </div>
</div>
