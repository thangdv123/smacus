@php
    $statePath = $getStatePath();
    $locales = \App\Filament\Support\Bilingual::LOCALES;
    $disabled = $isDisabled();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        class="pg"
        x-data="{
            state: $wire.$entangle(@js($statePath)),
            media: @js((object) $getMediaItems()),
            items: [],
            statePath: @js($statePath),
            locales: @js(array_keys($locales)),
            init() {
                this.items = this.normalize(this.state)
                this.ensureCover()
            },
            normalize(list) {
                return (Array.isArray(list) ? list : Object.values(list ?? {})).map((item) => ({
                    media_id: Number(item.media_id),
                    is_cover: !! item.is_cover,
                    alt: Object.fromEntries(this.locales.map((l) => [l, item.alt?.[l] ?? ''])),
                }))
            },
            ensureCover() {
                if (this.items.length && ! this.items.some((item) => item.is_cover)) {
                    this.items[0].is_cover = true
                }
            },
            sync() {
                this.ensureCover()
                this.state = JSON.parse(JSON.stringify(this.items))
            },
            open() {
                $wire.dispatch('open-media-library', {
                    ownerId: $wire.$id,
                    statePath: this.statePath,
                    multiple: true,
                    accept: 'image',
                    selected: this.items.map((item) => item.media_id),
                })
            },
            picked(detail) {
                if (detail.ownerId !== $wire.$id || detail.statePath !== this.statePath) return
                const ids = detail.items.map((m) => Number(m.id))
                detail.items.forEach((m) => { this.media[m.id] = { ...(this.media[m.id] ?? {}), ...m } })
                // Giữ thứ tự + alt của ảnh cũ còn được chọn, ảnh mới thêm vào cuối.
                const kept = this.items.filter((item) => ids.includes(item.media_id))
                const keptIds = kept.map((item) => item.media_id)
                const added = ids
                    .filter((id) => ! keptIds.includes(id))
                    .map((id) => ({ media_id: id, is_cover: false, alt: Object.fromEntries(this.locales.map((l) => [l, ''])) }))
                this.items = [...kept, ...added]
                this.sync()
            },
            remove(index) {
                this.items.splice(index, 1)
                this.sync()
            },
            setCover(index) {
                this.items.forEach((item, i) => { item.is_cover = i === index })
                this.sync()
            },
            reorder(event) {
                if (event.oldDraggableIndex === event.newDraggableIndex) return
                const [moved] = this.items.splice(event.oldDraggableIndex, 1)
                this.items.splice(event.newDraggableIndex, 0, moved)
                this.sync()
            },
            move(index, step) {
                const target = index + step
                if (target < 0 || target >= this.items.length) return
                const [moved] = this.items.splice(index, 1)
                this.items.splice(target, 0, moved)
                this.sync()
            },
        }"
        x-on:media-library-picked.window="picked($event.detail)"
        {{ $getExtraAttributeBag() }}
    >
        <p class="pg-empty" x-show="! items.length" x-cloak>
            Chưa có ảnh nào. Bấm “Thêm ảnh” để chọn từ thư viện media (chọn được nhiều ảnh một lúc).
        </p>

        <div
            class="pg-grid"
            x-show="items.length"
            x-cloak
            @unless ($disabled)
                x-sortable
                x-on:end.stop="reorder($event)"
                data-sortable-animation-duration="200"
            @endunless
        >
            <template x-for="(item, index) in items" x-bind:key="item.media_id">
                <div class="pg-card" x-bind:class="{ 'pg-card--cover': item.is_cover }" x-bind:x-sortable-item="item.media_id">
                    <div class="pg-thumb" x-sortable-handle title="Kéo để đổi thứ tự">
                        <img x-bind:src="media[item.media_id]?.url" alt="" x-show="media[item.media_id]?.url">
                        <span class="pg-missing" x-show="! media[item.media_id]?.url">Ảnh đã bị xóa</span>
                        <span class="pg-badge" x-show="item.is_cover">Ảnh đại diện</span>
                        <span class="pg-index" x-text="index + 1"></span>
                    </div>

                    <div class="pg-body">
                        <div class="pg-name" x-text="media[item.media_id]?.name ?? ('#' + item.media_id)"></div>

                        @foreach ($locales as $locale => $label)
                            <label class="pg-alt">
                                <span>Alt ({{ $locale === 'vi' ? 'Việt' : 'Anh' }})</span>
                                <input
                                    type="text"
                                    maxlength="{{ \App\Filament\Forms\Components\ProductGallery::ALT_MAX }}"
                                    x-model="item.alt[@js($locale)]"
                                    x-on:change="sync()"
                                    x-bind:placeholder="media[item.media_id]?.media_alt?.[@js($locale)] || 'Trống: dùng alt của ảnh trong thư viện'"
                                    @disabled($disabled)
                                >
                            </label>
                        @endforeach

                        @unless ($disabled)
                            <div class="pg-actions">
                                <button type="button" class="pg-btn" x-show="! item.is_cover" x-on:click="setCover(index)" title="Đặt làm ảnh đại diện">
                                    <x-filament::icon icon="heroicon-o-star" class="pg-icon" /> Đặt đại diện
                                </button>
                                <span class="pg-cover-note" x-show="item.is_cover">
                                    <x-filament::icon icon="heroicon-s-star" class="pg-icon" /> Đại diện
                                </span>
                                <span class="pg-spacer"></span>
                                <button type="button" class="pg-btn pg-btn--icon" x-on:click="move(index, -1)" x-bind:disabled="index === 0" title="Lên trước">
                                    <x-filament::icon icon="heroicon-m-chevron-left" class="pg-icon" />
                                </button>
                                <button type="button" class="pg-btn pg-btn--icon" x-on:click="move(index, 1)" x-bind:disabled="index === items.length - 1" title="Ra sau">
                                    <x-filament::icon icon="heroicon-m-chevron-right" class="pg-icon" />
                                </button>
                                <button type="button" class="pg-btn pg-btn--icon pg-btn--danger" x-on:click="remove(index)" title="Bỏ khỏi gallery (file vẫn còn trong thư viện)">
                                    <x-filament::icon icon="heroicon-m-x-mark" class="pg-icon" />
                                </button>
                            </div>
                        @endunless
                    </div>
                </div>
            </template>
        </div>

        @unless ($disabled)
            <div class="pg-toolbar">
                <x-filament::button color="gray" size="sm" icon="heroicon-o-photo" x-on:click="open()">
                    Thêm ảnh
                </x-filament::button>
                <span class="pg-hint" x-show="items.length > 1" x-cloak>Kéo ảnh để đổi thứ tự. Ảnh có sao là ảnh đại diện.</span>
            </div>
        @endunless
    </div>
</x-dynamic-component>
