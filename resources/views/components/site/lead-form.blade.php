@props(['form', 'id' => null, 'productId' => null, 'productName' => null])
{{--
    Form lead dùng chung cho đại lý / RFQ xuất khẩu / xin mẫu / OEM (P6). Ô lấy từ App\Support\LeadForms.
    Dùng chung JavaScript với form báo giá (data-quote-*): gửi bằng fetch, lỗi dưới từng ô, cảm ơn tại chỗ.
    Không có JavaScript: POST thường → trang cảm ơn riêng của form.
--}}
@use('App\Support\LeadForms')
@php
    $locale = app()->getLocale();
    $id ??= 'lead-'.$form;
    $definition = LeadForms::get($form);
    $hasFiles = isset($definition['fields']['attachments']);
    $input = 'mt-1 block w-full border border-neutral-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-neutral-400 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none aria-invalid:border-red-500';
    $label = 'block text-sm font-medium text-ink';
    $error = 'mt-1 text-sm text-red-600';
    // Ô ngắn đứng 2 cột trên màn hình rộng; ô dài (nội dung, file) chiếm cả hàng.
    $wide = ['message', 'attachments', 'product_interest'];
    $autocomplete = ['name' => 'name', 'phone' => 'tel', 'email' => 'email', 'company' => 'organization', 'company_website' => 'url', 'country' => 'country-name', 'province_state' => 'address-level1'];
@endphp
<div {{ $attributes->merge(['class' => 'relative']) }} data-quote-wrapper>
    <form method="post" action="{{ \App\Support\PublicUrl::path('lead_submit', $locale, $form) }}" class="grid gap-4 sm:grid-cols-2"
          data-quote-form data-event-name="{{ $definition['event'] }}" novalidate @if ($hasFiles) enctype="multipart/form-data" @endif>
        @csrf
        <input type="hidden" name="ts" value="{{ \App\Http\Controllers\Site\LeadFormController::timestamp() }}">
        <input type="hidden" name="product_id" value="{{ $productId }}" data-quote-product-id>
        @foreach (['source_url', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid'] as $hidden)
            <input type="hidden" name="{{ $hidden }}" data-attr="{{ $hidden }}">
        @endforeach
        {{-- Ô bẫy chống spam: người thật không thấy --}}
        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            <label for="{{ $id }}-fax">Fax</label>
            <input type="text" id="{{ $id }}-fax" name="{{ \App\Http\Controllers\Site\LeadFormController::HONEYPOT }}" tabindex="-1" autocomplete="off">
        </div>

        <p @class(['bg-paper px-3 py-2 text-sm text-ink sm:col-span-2', 'hidden' => ! $productName]) data-quote-product>
            {{ __('site.quote_form.product') }}: <strong data-quote-product-name>{{ $productName }}</strong>
        </p>

        @foreach ($definition['fields'] as $field => $options)
            @php
                $type = $options['input'] ?? 'text';
                $required = $options['required'] ?? false;
                $fieldId = $id.'-'.str_replace('_', '-', $field);
            @endphp
            <div @class(['sm:col-span-2' => in_array($field, $wide, true)])>
                <label for="{{ $fieldId }}" class="{{ $label }}">
                    {{ LeadForms::label($form, $field) }}
                    @if ($required)<span class="text-red-600" title="{{ __('site.quote_form.required_note') }}">*</span>@endif
                </label>

                @if ($type === 'textarea')
                    <textarea id="{{ $fieldId }}" name="{{ $field }}" rows="4" maxlength="{{ LeadForms::max($field) }}" @required($required) class="{{ $input }}"
                              @error($field) aria-invalid="true" @enderror>{{ old($field) }}</textarea>
                @elseif ($type === 'incoterm')
                    <select id="{{ $fieldId }}" name="{{ $field }}" class="{{ $input }}">
                        <option value="">{{ __('site.lead_forms.incoterm_unknown') }}</option>
                        @foreach (LeadForms::INCOTERMS as $term)
                            <option value="{{ $term }}" @selected(old($field) === $term)>{{ $term }}</option>
                        @endforeach
                    </select>
                @elseif ($type === 'files')
                    <input type="file" id="{{ $fieldId }}" name="attachments[]" multiple
                           accept="{{ collect(LeadForms::FILE_MIMES)->map(fn ($e) => '.'.$e)->implode(',') }}"
                           class="mt-1 block w-full border border-dashed border-neutral-300 bg-white px-3 py-2.5 text-sm text-neutral-600 file:mr-3 file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink">
                    <p class="mt-1 text-xs text-neutral-500">{{ __('site.lead_forms.files_hint', ['count' => LeadForms::MAX_FILES, 'size' => LeadForms::MAX_FILE_KB / 1024]) }}</p>
                @else
                    <input type="{{ $type }}" id="{{ $fieldId }}" name="{{ $field }}" value="{{ old($field) }}" maxlength="{{ $type === 'tel' ? 20 : LeadForms::max($field) }}"
                           @required($required) class="{{ $input }}"
                           @isset($autocomplete[$field]) autocomplete="{{ $autocomplete[$field] }}" @endisset
                           @if ($type === 'tel') inputmode="tel" placeholder="{{ $locale === 'vi' ? '0901 234 567' : '+1 555 123 4567' }}" @endif
                           @if ($type === 'url') placeholder="https://" @endif
                           @if ($field === 'product_interest') placeholder="{{ __('site.lead_forms.product_placeholder') }}" @endif
                           @error($field) aria-invalid="true" @enderror>
                @endif
                <p class="{{ $error }}" data-error-for="{{ $field }}">@error($field){{ $message }}@enderror @error($field.'.*'){{ $message }}@enderror</p>
            </div>
        @endforeach

        <p class="{{ $error }} sm:col-span-2" data-error-for="form" role="alert">@error('form'){{ $message }}@enderror</p>

        <button type="submit" class="btn-brand w-full !py-3.5 !text-base sm:col-span-2" data-quote-submit
                data-label="{{ __('site.lead_forms.'.$form.'.submit') }}" data-sending="{{ __('site.quote_form.sending') }}">
            {{ __('site.lead_forms.'.$form.'.submit') }}
        </button>
    </form>

    {{-- Lời cảm ơn (hiện sau khi gửi thành công bằng JavaScript) --}}
    <div class="hidden py-8 text-center" data-quote-success role="status" tabindex="-1">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand/10 text-accent">
            <x-site.icon name="check-badge" class="size-9" />
        </div>
        <p class="mt-4 font-display text-2xl font-semibold uppercase text-ink">{{ __('site.lead_forms.thanks_title') }}</p>
        <p class="mt-2 text-[15px] text-neutral-600">{{ __('site.lead_forms.'.$form.'.thanks') }}</p>
    </div>
</div>
