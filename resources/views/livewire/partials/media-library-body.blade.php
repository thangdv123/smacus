{{-- Phần thân thư viện media: dùng chung cho trang quản lý và popup chọn file --}}
<div
    class="ml"
    x-data="{ dragging: false, progress: null }"
    x-on:dragover.prevent="if ($event.dataTransfer.types.includes('Files')) dragging = true"
    x-on:dragleave.prevent="if (! $el.contains($event.relatedTarget)) dragging = false"
    x-on:drop.prevent="
        dragging = false;
        if ($event.dataTransfer.files.length) {
            progress = 0;
            $wire.uploadMultiple('uploads', $event.dataTransfer.files,
                () => progress = null,
                () => progress = null,
                (e) => progress = e.detail.progress);
        }
    "
    x-on:livewire-upload-start="progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    x-on:livewire-upload-finish="progress = null"
    x-on:livewire-upload-error="progress = null"
    x-bind:class="{ 'ml--dragging': dragging }"
>
    {{-- Thanh công cụ --}}
    <div class="ml-toolbar">
        <label class="ml-upload-btn">
            <input type="file" multiple accept="{{ $acceptAttribute }}" wire:model="uploads" class="ml-hidden">
            <x-filament::icon icon="heroicon-o-arrow-up-tray" class="ml-icon" />
            <span>Tải file lên</span>
        </label>
        <span class="ml-hint">
            hoặc kéo-thả file vào khung này · tối đa {{ \App\Services\Media\MediaUploader::MAX_KB / 1024 }} MB/file ·
            {{ $accept === 'image' ? 'JPG, PNG, WebP, GIF' : 'JPG, PNG, WebP, GIF, PDF' }}
        </span>

        <div class="ml-spacer"></div>

        @if ($accept !== 'image')
            <select wire:model.live="type" class="ml-control">
                <option value="">Tất cả file</option>
                <option value="image">Hình ảnh</option>
                <option value="document">Tài liệu (PDF)</option>
            </select>
        @endif

        <input
            type="search"
            wire:model.live.debounce.400ms="search"
            x-on:keydown.enter.prevent
            placeholder="Tìm trong mọi thư mục…"
            class="ml-control ml-search"
        >
    </div>

    {{-- Thư mục: breadcrumb + thao tác --}}
    <div class="ml-folderbar">
        <nav class="ml-breadcrumb" aria-label="Thư mục">
            <button type="button" wire:click="openFolder(null)" @class(['ml-crumb', 'ml-crumb--current' => ! $currentFolder])>
                <x-filament::icon icon="heroicon-o-home" class="ml-icon-sm" />
                Thư viện
            </button>
            @foreach ($breadcrumbs as $crumb)
                <span class="ml-crumb-sep">›</span>
                <button type="button" wire:click="openFolder({{ $crumb->id }})" @class(['ml-crumb', 'ml-crumb--current' => $loop->last])>
                    {{ $crumb->name }}
                </button>
            @endforeach
            @if (filled($search))
                <span class="ml-hint">· đang tìm trong mọi thư mục</span>
            @endif
        </nav>

        <div class="ml-spacer"></div>

        @if ($folderFormMode)
            <div class="ml-folder-form">
                <input
                    type="text"
                    wire:model="folderName"
                    wire:keydown.enter.prevent="saveFolder"
                    x-on:keydown.escape.stop="$wire.cancelFolderForm()"
                    x-init="$nextTick(() => $el.focus())"
                    placeholder="{{ $folderFormMode === 'rename' ? 'Tên mới của thư mục' : 'Tên thư mục mới' }}"
                    maxlength="100"
                    class="ml-control"
                >
                <x-filament::button size="sm" wire:click="saveFolder" wire:target="saveFolder">
                    {{ $folderFormMode === 'rename' ? 'Đổi tên' : 'Tạo' }}
                </x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="cancelFolderForm">Hủy</x-filament::button>
            </div>
        @else
            <x-filament::button size="sm" color="gray" icon="heroicon-o-folder-plus" wire:click="startCreateFolder">Thư mục mới</x-filament::button>
            @if ($currentFolder)
                <x-filament::button size="sm" color="gray" icon="heroicon-o-pencil-square" wire:click="startRenameFolder">Đổi tên</x-filament::button>
                <x-filament::button
                    size="sm"
                    color="danger"
                    outlined
                    icon="heroicon-o-trash"
                    wire:click="deleteFolder"
                    wire:confirm="Xóa thư mục &quot;{{ $currentFolder->name }}&quot;? File và thư mục con bên trong sẽ được chuyển lên thư mục cha (không bị xóa)."
                >Xóa thư mục</x-filament::button>
            @endif
        @endif
    </div>
    @error('folderName') <p class="ml-error">{{ $message }}</p> @enderror

    {{-- Thanh thao tác (luôn ở trên đầu lưới) --}}
    @php($selectedCount = count($selected))
    <div @class(['ml-bulkbar', 'ml-bulkbar--active' => $selectedCount > 0])>
        @if ($allowsMultiple)
            <button
                type="button"
                role="checkbox"
                aria-checked="{{ $allVisibleSelected ? 'true' : 'false' }}"
                wire:click="toggleSelectAll"
                @class(['ml-selectall', 'ml-selectall--on' => $allVisibleSelected])
                @disabled($items->isEmpty())
            >
                <span @class(['ml-checkbox', 'ml-checkbox--checked' => $allVisibleSelected])>
                    <x-filament::icon icon="heroicon-m-check" class="ml-checkbox-icon" />
                </span>
                Chọn tất cả
            </button>
        @endif

        <span class="ml-bulkbar-count">
            {{ $selectedCount ? "Đã chọn {$selectedCount} file" : ($allowsMultiple ? 'Tick ô vuông ở góc file để chọn nhiều (giữ Shift để chọn cả dãy)' : 'Bấm vào file để chọn') }}
        </span>
        @if ($selectedCount)
            <button type="button" class="ml-link" wire:click="clearSelection">Bỏ chọn</button>
        @endif

        <div class="ml-spacer"></div>

        @if ($allowsMultiple)
            <select wire:model="moveTo" class="ml-control ml-move-select" @disabled(! $selectedCount)>
                <option value="">Chuyển đến thư mục…</option>
                <option value="root">Thư viện (thư mục gốc)</option>
                @foreach ($folderOptions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-filament::button size="sm" color="gray" wire:click="moveSelected" wire:target="moveSelected" :disabled="! $selectedCount">Chuyển</x-filament::button>
        @endif

        <x-filament::button
            size="sm"
            color="danger"
            icon="heroicon-o-trash"
            wire:click="deleteSelected"
            :disabled="! $selectedCount"
            wire:confirm="Xóa vĩnh viễn {{ $selectedCount }} file đã chọn? File sẽ bị xóa khỏi máy chủ, nơi đang dùng các file này sẽ mất ảnh."
        >Xóa{{ $selectedCount ? " ({$selectedCount})" : '' }}</x-filament::button>
    </div>

    <div class="ml-progress" x-show="progress !== null" x-cloak>
        <div class="ml-progress-bar" x-bind:style="`width: ${progress}%`"></div>
    </div>
    <div class="ml-processing" wire:loading.flex wire:target="uploads">
        <x-filament::loading-indicator class="ml-icon" />
        <span>Đang tải lên và xử lý ảnh…</span>
    </div>

    <div class="ml-dropzone-hint" x-show="dragging" x-cloak>
        Thả file vào đây để tải lên{{ $currentFolder ? ' thư mục "'.$currentFolder->name.'"' : '' }}
    </div>

    <div class="ml-body">
        {{-- Lưới thư mục + file --}}
        <div class="ml-grid-wrap">
            @if ($items->isEmpty() && $folders->isEmpty() && ! $currentFolder)
                <div class="ml-empty">
                    <x-filament::icon icon="heroicon-o-photo" class="ml-empty-icon" />
                    <p>{{ filled($search) || filled($type) ? 'Không tìm thấy file phù hợp.' : 'Thư viện chưa có file nào. Hãy tải file lên.' }}</p>
                </div>
            @else
                <ul class="ml-grid">
                    @if ($currentFolder && blank($search))
                        <li wire:key="folder-up">
                            <button type="button" class="ml-tile ml-folder" wire:click="openFolder({{ $currentFolder->parent_id ?? 'null' }})" title="Lên thư mục cha">
                                <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="ml-folder-icon" />
                                <span class="ml-folder-name">Lên một cấp</span>
                            </button>
                        </li>
                    @endif

                    @foreach ($folders as $folder)
                        <li wire:key="folder-{{ $folder->id }}">
                            <button type="button" class="ml-tile ml-folder" wire:click="openFolder({{ $folder->id }})" title="{{ $folder->name }}">
                                <x-filament::icon icon="heroicon-s-folder" class="ml-folder-icon ml-folder-icon--filled" />
                                <span class="ml-folder-name">{{ $folder->name }}</span>
                                <span class="ml-folder-count">
                                    {{ $folder->media_count }} file{{ $folder->children_count ? ' · '.$folder->children_count.' thư mục' : '' }}
                                </span>
                            </button>
                        </li>
                    @endforeach

                    @foreach ($items as $item)
                        @php($isSelected = in_array($item->id, $selected, true))
                        <li wire:key="media-{{ $item->id }}">
                            <div
                                @class([
                                    'ml-tile',
                                    'ml-tile--selected' => $isSelected,
                                    'ml-tile--active' => $activeId === $item->id,
                                ])
                            >
                                {{-- Bấm ảnh: trang quản lý / chọn nhiều = xem chi tiết; ô chỉ nhận 1 file = chọn file --}}
                                <button
                                    type="button"
                                    class="ml-tile-main"
                                    wire:click="{{ $allowsMultiple ? "setActive({$item->id})" : "toggle({$item->id})" }}"
                                    title="{{ $item->displayName() }}{{ filled($search) ? ' — '.($item->folder?->name ?? 'Thư viện') : '' }}"
                                >
                                    @if ($item->isImage())
                                        <img src="{{ $item->url('thumb') }}" alt="" loading="lazy">
                                    @else
                                        <span class="ml-file">
                                            <x-filament::icon icon="heroicon-o-document-text" class="ml-file-icon" />
                                            <span class="ml-file-ext">{{ strtoupper(pathinfo($item->filename, PATHINFO_EXTENSION)) }}</span>
                                            <span class="ml-file-name">{{ $item->displayName() }}</span>
                                        </span>
                                    @endif
                                </button>

                                @if ($allowsMultiple)
                                    {{-- Checkbox chọn nhiều (Shift + bấm: chọn cả dãy) --}}
                                    <button
                                        type="button"
                                        role="checkbox"
                                        aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                        aria-label="Chọn {{ $item->displayName() }}"
                                        class="ml-tile-check"
                                        wire:click="toggle({{ $item->id }}, $event.shiftKey)"
                                    >
                                        <span @class(['ml-checkbox', 'ml-checkbox--checked' => $isSelected])>
                                            <x-filament::icon icon="heroicon-m-check" class="ml-checkbox-icon" />
                                        </span>
                                    </button>
                                @elseif ($isSelected)
                                    <span class="ml-check">
                                        <x-filament::icon icon="heroicon-m-check" class="ml-check-icon" />
                                    </span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($items->isEmpty())
                    <p class="ml-hint ml-folder-empty">
                        {{ filled($search) || filled($type) ? 'Không tìm thấy file phù hợp.' : 'Thư mục này chưa có file. Kéo-thả hoặc bấm "Tải file lên" để thêm.' }}
                    </p>
                @endif

                @if ($hasMore)
                    <div class="ml-more">
                        <x-filament::button color="gray" size="sm" wire:click="loadMore">Tải thêm</x-filament::button>
                    </div>
                @endif
            @endif
        </div>

        {{-- Chi tiết file --}}
        <aside class="ml-details" wire:key="details-{{ $activeId ?? 'none' }}">
            @if ($active)
                <h3 class="ml-details-heading">Chi tiết file</h3>

                <div class="ml-preview">
                    @if ($active->isImage())
                        <img src="{{ $active->url('medium') }}" alt="">
                    @else
                        <x-filament::icon icon="heroicon-o-document-text" class="ml-preview-icon" />
                    @endif
                </div>

                <dl class="ml-meta">
                    <dt>Tên file gốc</dt><dd>{{ $active->original_name }}</dd>
                    <dt>Thư mục</dt><dd>{{ $active->folder?->name ?? 'Thư viện (gốc)' }}</dd>
                    <dt>Loại</dt><dd>{{ $active->mime_type }}</dd>
                    <dt>Dung lượng</dt><dd>{{ $active->humanSize() }}</dd>
                    @if ($active->width)
                        <dt>Kích thước</dt><dd>{{ $active->width }} × {{ $active->height }} px</dd>
                    @endif
                    <dt>Ngày tải lên</dt><dd>{{ $active->created_at?->format('d/m/Y H:i') }}</dd>
                </dl>

                <div class="ml-field" x-data="{ copied: false }">
                    <label class="ml-label">Đường dẫn file</label>
                    <div class="ml-copy">
                        <input type="text" readonly value="{{ $active->url() }}" class="ml-control" x-on:focus="$el.select()">
                        <x-filament::button
                            color="gray"
                            size="sm"
                            x-on:click="navigator.clipboard.writeText(@js($active->url())); copied = true; setTimeout(() => copied = false, 1500)"
                        >
                            <span x-text="copied ? 'Đã chép' : 'Chép'"></span>
                        </x-filament::button>
                    </div>
                </div>

                <div class="ml-field">
                    <label class="ml-label" for="ml-title-{{ $this->getId() }}">Tiêu đề</label>
                    <input id="ml-title-{{ $this->getId() }}" type="text" wire:model="details.title" x-on:keydown.enter.prevent class="ml-control">
                    @error('details.title') <p class="ml-error">{{ $message }}</p> @enderror
                </div>

                @if ($active->isImage())
                    @foreach ($locales as $locale => $label)
                        <div class="ml-field">
                            <label class="ml-label" for="ml-alt-{{ $locale }}-{{ $this->getId() }}">Văn bản thay thế (alt) – {{ $label }}</label>
                            <input id="ml-alt-{{ $locale }}-{{ $this->getId() }}" type="text" wire:model="details.alt.{{ $locale }}" x-on:keydown.enter.prevent class="ml-control">
                            @error('details.alt.'.$locale) <p class="ml-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <p class="ml-hint">Alt mô tả nội dung ảnh, giúp SEO và người khiếm thị.</p>
                @endif

                <div class="ml-details-actions">
                    <x-filament::button size="sm" wire:click="saveDetails" wire:target="saveDetails">Lưu thông tin</x-filament::button>
                    <button
                        type="button"
                        class="ml-delete"
                        wire:click="delete({{ $active->id }})"
                        wire:confirm="Xóa vĩnh viễn file &quot;{{ $active->displayName() }}&quot;? File sẽ bị xóa khỏi máy chủ, nơi đang dùng file này sẽ mất ảnh."
                    >Xóa vĩnh viễn</button>
                </div>
            @else
                <p class="ml-hint ml-details-empty">
                    {{ $allowsMultiple ? 'Bấm vào ảnh để xem chi tiết, sửa tiêu đề / alt. Tick ô vuông để chọn nhiều file.' : 'Bấm vào file để chọn và xem chi tiết.' }}
                </p>
            @endif
        </aside>
    </div>
</div>
