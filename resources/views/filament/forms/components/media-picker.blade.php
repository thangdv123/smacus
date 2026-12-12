@php
    $statePath = $getStatePath();
    $multiple = $isMultiple();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        class="mlp"
        x-data="{
            state: $wire.$entangle(@js($statePath)),
            items: @js($getSelectedItems()),
            statePath: @js($statePath),
            multiple: @js($multiple),
            accept: @js($acceptsDocuments() ? 'any' : 'image'),
            open() {
                $wire.dispatch('open-media-library', {
                    ownerId: $wire.$id,
                    statePath: this.statePath,
                    multiple: this.multiple,
                    accept: this.accept,
                    selected: this.items.map((item) => item.id),
                })
            },
            picked(detail) {
                if (detail.ownerId !== $wire.$id || detail.statePath !== this.statePath) return
                this.items = this.multiple ? detail.items : detail.items.slice(0, 1)
                this.sync()
            },
            remove(id) {
                this.items = this.items.filter((item) => item.id !== id)
                this.sync()
            },
            sync() {
                this.state = this.multiple
                    ? this.items.map((item) => item.id)
                    : (this.items[0]?.id ?? null)
            },
        }"
        x-on:media-library-picked.window="picked($event.detail)"
        {{ $getExtraAttributeBag() }}
    >
        <div class="mlp-items" x-show="items.length" x-cloak>
            <template x-for="item in items" x-bind:key="item.id">
                <div class="mlp-item" x-bind:title="item.name">
                    <template x-if="item.is_image">
                        <img x-bind:src="item.url" alt="">
                    </template>
                    <template x-if="! item.is_image">
                        <div class="ml-file">
                            <x-filament::icon icon="heroicon-o-document-text" class="ml-file-icon" />
                            <span class="ml-file-ext" x-text="item.extension"></span>
                            <span class="ml-file-name" x-text="item.name"></span>
                        </div>
                    </template>
                    @unless ($isDisabled())
                        <button type="button" class="mlp-remove" x-on:click="remove(item.id)" title="Bỏ chọn">
                            <x-filament::icon icon="heroicon-m-x-mark" />
                        </button>
                    @endunless
                </div>
            </template>
        </div>

        @unless ($isDisabled())
            <div class="mlp-actions">
                <x-filament::button color="gray" size="sm" icon="heroicon-o-photo" x-on:click="open()">
                    <span x-text="items.length ? @js($multiple ? 'Thêm / bỏ ảnh' : 'Đổi ảnh') : @js($multiple ? 'Thêm ảnh' : 'Chọn ảnh')"></span>
                </x-filament::button>
            </div>
        @endunless
    </div>
</x-dynamic-component>
