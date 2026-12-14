<?php

namespace App\Livewire;

use App\Filament\Support\Bilingual;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Services\Media\MediaUploader;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Thư viện media kiểu WordPress: thư mục, upload, chọn nhiều, chuyển thư mục, xóa.
 * - picker = false: nhúng trong trang "Thư viện media" (quản lý).
 * - picker = true : popup dùng chung cho mọi ô MediaPicker (render 1 lần ở cuối trang admin).
 */
class MediaLibrary extends Component
{
    use WithFileUploads;

    public const MODAL_ID = 'media-library-picker';

    private const PER_PAGE = 40;

    #[Locked]
    public bool $picker = false;

    public bool $isOpen = false;

    /** Ô MediaPicker đang mở popup: id component Livewire + statePath của ô. */
    #[Locked]
    public string $ownerId = '';

    #[Locked]
    public string $statePath = '';

    #[Locked]
    public bool $multiple = false;

    /** 'image' = chỉ ảnh, 'any' = ảnh + PDF */
    #[Locked]
    public string $accept = 'any';

    /** @var list<int> File đang được chọn (đánh dấu). */
    public array $selected = [];

    public ?int $activeId = null;

    /** File tick gần nhất (để Shift + tick chọn cả dãy). */
    public ?int $lastToggledId = null;

    /** @var array{title: string|null, alt: array<string, string|null>} */
    public array $details = ['title' => null, 'alt' => []];

    /** Thư mục đang mở (null = gốc). */
    public ?int $folderId = null;

    /** null | 'create' | 'rename' */
    public ?string $folderFormMode = null;

    public string $folderName = '';

    /** Đích khi chuyển file: '' (chưa chọn) | 'root' | id thư mục */
    public string $moveTo = '';

    public string $search = '';

    /** '' | 'image' | 'document' */
    public string $type = '';

    public int $limit = self::PER_PAGE;

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploads = [];

    public function boot(): void
    {
        // Module 13: chỉ admin dùng thư viện media.
        abort_unless((bool) Filament::auth()->user()?->isAdmin(), 403);
    }

    /** Có được đánh dấu nhiều file không (trang quản lý luôn được; popup tùy ô). */
    public function allowsMultiple(): bool
    {
        return ! $this->picker || $this->multiple;
    }

    // ------------------------------------------------------------------
    // Popup
    // ------------------------------------------------------------------

    /**
     * @param  list<int|string>  $selected
     */
    #[On('open-media-library')]
    public function open(string $ownerId, string $statePath, bool $multiple = false, string $accept = 'image', array $selected = []): void
    {
        if (! $this->picker) {
            return;
        }

        $this->ownerId = $ownerId;
        $this->statePath = $statePath;
        $this->multiple = $multiple;
        $this->accept = in_array($accept, ['image', 'any'], true) ? $accept : 'image';
        $this->selected = array_values(array_map('intval', $selected));
        $this->type = '';
        $this->search = '';
        $this->moveTo = '';
        $this->lastToggledId = null;
        $this->cancelFolderForm();
        $this->openFolder(null);
        $this->setActive($this->selected[0] ?? null);
        $this->isOpen = true;

        $this->dispatch('open-modal', id: self::MODAL_ID);
    }

    public function confirmSelection(): void
    {
        $items = Media::query()
            ->whereIn('id', $this->selected)
            ->get()
            ->sortBy(fn (Media $media): int|false => array_search($media->getKey(), $this->selected, true))
            ->map(fn (Media $media): array => $media->toPickerItem())
            ->values()
            ->all();

        $this->dispatch('media-library-picked', ownerId: $this->ownerId, statePath: $this->statePath, items: $items);
        $this->close();
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->dispatch('close-modal', id: self::MODAL_ID);
    }

    // ------------------------------------------------------------------
    // Thư mục
    // ------------------------------------------------------------------

    public function openFolder(?int $id): void
    {
        $this->folderId = $id !== null && MediaFolder::whereKey($id)->exists() ? $id : null;
        $this->limit = self::PER_PAGE;
        $this->search = '';
        $this->cancelFolderForm();
    }

    public function startCreateFolder(): void
    {
        $this->folderFormMode = 'create';
        $this->folderName = '';
        $this->resetErrorBag('folderName');
    }

    public function startRenameFolder(): void
    {
        $folder = $this->currentFolder();

        if (! $folder) {
            return;
        }

        $this->folderFormMode = 'rename';
        $this->folderName = $folder->name;
        $this->resetErrorBag('folderName');
    }

    public function cancelFolderForm(): void
    {
        $this->folderFormMode = null;
        $this->folderName = '';
        $this->resetErrorBag('folderName');
    }

    public function saveFolder(): void
    {
        $this->folderName = trim(preg_replace('/\s+/u', ' ', $this->folderName) ?? '');

        $this->validate(
            ['folderName' => ['required', 'string', 'max:100']],
            [],
            ['folderName' => 'tên thư mục'],
        );

        if ($this->folderFormMode === 'rename') {
            $folder = $this->currentFolder();

            if (! $folder) {
                return;
            }

            if ($this->nameTaken($this->folderName, $folder->parent_id, $folder->getKey())) {
                return;
            }

            $folder->update(['name' => $this->folderName]);
            Notification::make()->success()->title('Đã đổi tên thư mục')->send();
        } else {
            if ($this->nameTaken($this->folderName, $this->folderId)) {
                return;
            }

            $folder = MediaFolder::create(['parent_id' => $this->folderId, 'name' => $this->folderName]);
            Notification::make()->success()->title("Đã tạo thư mục \"{$folder->name}\"")->send();
        }

        $this->cancelFolderForm();
    }

    /**
     * Xóa thư mục đang mở: file và thư mục con bên trong chuyển lên thư mục cha.
     */
    public function deleteFolder(): void
    {
        $folder = $this->currentFolder();

        if (! $folder) {
            return;
        }

        $parentId = $folder->parent_id;
        $name = $folder->name;

        DB::transaction(function () use ($folder, $parentId): void {
            Media::where('folder_id', $folder->getKey())->update(['folder_id' => $parentId]);

            foreach ($folder->children()->get() as $child) {
                $child->update([
                    'parent_id' => $parentId,
                    'name' => MediaFolder::uniqueName($child->name, $parentId, $child->getKey()),
                ]);
            }

            $folder->delete();
        });

        $this->openFolder($parentId);
        Notification::make()->success()->title("Đã xóa thư mục \"{$name}\"")->body('File bên trong đã được chuyển lên thư mục cha.')->send();
    }

    // ------------------------------------------------------------------
    // Upload
    // ------------------------------------------------------------------

    public function updatedUploads(): void
    {
        $extensions = $this->accept === 'image'
            ? MediaUploader::IMAGE_EXTENSIONS
            : [...MediaUploader::IMAGE_EXTENSIONS, ...MediaUploader::DOCUMENT_EXTENSIONS];

        try {
            $this->validate(
                ['uploads.*' => ['file', 'max:'.MediaUploader::MAX_KB, 'mimes:'.implode(',', $extensions)]],
                [
                    'uploads.*.max' => 'File :position vượt quá '.(MediaUploader::MAX_KB / 1024).' MB.',
                    'uploads.*.mimes' => 'File :position không đúng định dạng (cho phép: '.implode(', ', $extensions).').',
                    'uploads.*.file' => 'File :position tải lên bị lỗi.',
                ],
            );
        } catch (ValidationException $e) {
            $this->uploads = [];
            Notification::make()->danger()->title('Không tải lên được')->body(implode("\n", $e->validator->errors()->all()))->send();

            return;
        }

        $uploader = app(MediaUploader::class);
        $folderId = $this->folderId !== null && MediaFolder::whereKey($this->folderId)->exists() ? $this->folderId : null;
        $newIds = [];
        $failed = [];

        foreach ($this->uploads as $file) {
            try {
                $newIds[] = $uploader->store($file, Filament::auth()->id(), $folderId)->getKey();
            } catch (Throwable $e) {
                report($e);
                $failed[] = $file->getClientOriginalName().': '.($e instanceof InvalidArgumentException ? $e->getMessage() : 'lỗi xử lý file.');
            } finally {
                $file->delete();
            }
        }

        $this->uploads = [];

        if ($newIds !== []) {
            // Trong popup: file vừa tải lên được chọn luôn.
            if ($this->picker) {
                $this->selected = $this->multiple
                    ? array_values(array_unique([...$this->selected, ...$newIds]))
                    : [end($newIds)];
            }

            $this->setActive(end($newIds));
            Notification::make()->success()->title('Đã tải lên '.count($newIds).' file')->send();
        }

        if ($failed !== []) {
            Notification::make()->danger()->title('Một số file không tải lên được')->body(implode("\n", $failed))->persistent()->send();
        }
    }

    // ------------------------------------------------------------------
    // Chọn / chi tiết
    // ------------------------------------------------------------------

    /**
     * Tick / bỏ tick một file. $range = true (giữ Shift): chọn cả dãy từ file tick trước đó đến file này.
     */
    public function toggle(int $id, bool $range = false): void
    {
        if (! $this->allowsMultiple()) {
            // Ô chỉ nhận 1 file: bấm là chọn file đó (bấm lại thì bỏ chọn).
            $this->selected = $this->selected === [$id] ? [] : [$id];
            $this->setActive($id);

            return;
        }

        if ($range && $this->lastToggledId !== null) {
            $visible = $this->visibleIds();
            $from = array_search($this->lastToggledId, $visible, true);
            $to = array_search($id, $visible, true);

            if ($from !== false && $to !== false) {
                $rangeIds = array_slice($visible, min($from, $to), abs($to - $from) + 1);
                $this->selected = array_values(array_unique([...$this->selected, ...$rangeIds]));
                $this->lastToggledId = $id;

                return;
            }
        }

        $this->selected = in_array($id, $this->selected, true)
            ? array_values(array_diff($this->selected, [$id]))
            : [...$this->selected, $id];

        $this->lastToggledId = $id;
    }

    /** Ô "Chọn tất cả": đã chọn hết các file đang hiện thì bỏ chọn chúng, chưa thì chọn hết. */
    public function toggleSelectAll(): void
    {
        if (! $this->allowsMultiple()) {
            return;
        }

        $visible = $this->visibleIds();

        $this->selected = array_diff($visible, $this->selected) === []
            ? array_values(array_diff($this->selected, $visible))
            : array_values(array_unique([...$this->selected, ...$visible]));
    }

    /** @return list<int> Id các file đang hiện trong lưới, đúng thứ tự hiển thị. */
    private function visibleIds(): array
    {
        return $this->query()->latest('id')->limit($this->limit)->pluck('id')->all();
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->lastToggledId = null;
    }

    public function setActive(?int $id): void
    {
        $media = $id ? Media::with('translations')->find($id) : null;
        $this->activeId = $media?->getKey();
        $this->details = [
            'title' => $media?->title,
            'alt' => collect(array_keys(Bilingual::LOCALES))
                ->mapWithKeys(fn (string $locale): array => [$locale => $media?->getTranslation($locale, false)?->alt])
                ->all(),
        ];
        $this->resetErrorBag(['details.title', 'details.alt.vi', 'details.alt.en']);
    }

    public function saveDetails(): void
    {
        $media = Media::findOrFail($this->activeId);

        $this->validate([
            'details.title' => ['nullable', 'string', 'max:255'],
            'details.alt.*' => ['nullable', 'string', 'max:255'],
        ], [], [
            'details.title' => 'tiêu đề',
            'details.alt.*' => 'văn bản thay thế (alt)',
        ]);

        $media->title = filled($this->details['title']) ? trim($this->details['title']) : null;

        foreach (array_keys(Bilingual::LOCALES) as $locale) {
            $alt = trim((string) ($this->details['alt'][$locale] ?? ''));
            $media->translateOrNew($locale)->alt = $alt === '' ? null : $alt;
        }

        $media->save();

        Notification::make()->success()->title('Đã lưu thông tin file')->send();
    }

    // ------------------------------------------------------------------
    // Chuyển thư mục / xóa
    // ------------------------------------------------------------------

    public function moveSelected(): void
    {
        if ($this->selected === [] || $this->moveTo === '') {
            return;
        }

        $target = $this->moveTo === 'root' ? null : MediaFolder::find((int) $this->moveTo);

        if ($this->moveTo !== 'root' && ! $target) {
            $this->moveTo = '';

            return;
        }

        $count = Media::whereIn('id', $this->selected)->update(['folder_id' => $target?->getKey()]);

        $this->moveTo = '';

        if (! $this->picker) {
            $this->selected = [];
        }

        Notification::make()->success()
            ->title("Đã chuyển {$count} file đến \"".($target?->name ?? 'Thư mục gốc').'"')
            ->send();
    }

    public function delete(int $id): void
    {
        $this->deleteIds([$id]);
    }

    public function deleteSelected(): void
    {
        $this->deleteIds($this->selected);
    }

    /**
     * @param  list<int>  $ids
     */
    private function deleteIds(array $ids): void
    {
        $items = Media::whereIn('id', $ids)->get();

        if ($items->isEmpty()) {
            return;
        }

        $items->each->delete(); // từng bản ghi để xóa luôn file trên ổ đĩa

        $deleted = $items->modelKeys();
        $this->selected = array_values(array_diff($this->selected, $deleted));

        if (in_array($this->activeId, $deleted, true)) {
            $this->setActive(null);
        }

        Notification::make()->success()
            ->title($items->count() === 1 ? 'Đã xóa "'.$items->first()->displayName().'"' : 'Đã xóa '.$items->count().' file')
            ->send();
    }

    // ------------------------------------------------------------------

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function updatedSearch(): void
    {
        $this->limit = self::PER_PAGE;
    }

    public function updatedType(): void
    {
        $this->limit = self::PER_PAGE;
    }

    public function render(): View
    {
        $items = new Collection;
        $folders = new Collection;
        $hasMore = false;
        $loaded = ! $this->picker || $this->isOpen;
        $currentFolder = $this->currentFolder();

        if ($loaded) {
            $items = $this->query()->with('folder')->latest('id')->limit($this->limit + 1)->get();
            $hasMore = $items->count() > $this->limit;
            $items = $items->take($this->limit);

            if (blank($this->search)) {
                $folders = MediaFolder::query()
                    ->inFolder($this->folderId)
                    ->withCount(['media', 'children'])
                    ->orderBy('name')
                    ->get();
            }
        }

        return view('livewire.media-library', [
            'items' => $items,
            'folders' => $folders,
            'hasMore' => $hasMore,
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $currentFolder?->ancestorsAndSelf() ?? collect(),
            'folderOptions' => $loaded && $this->allowsMultiple() ? MediaFolder::treeOptions() : [],
            'allVisibleSelected' => $items->isNotEmpty() && $items->modelKeys() === array_values(array_intersect($items->modelKeys(), $this->selected)),
            'active' => $this->activeId ? Media::with('folder')->find($this->activeId) : null,
            'locales' => Bilingual::LOCALES,
            'allowsMultiple' => $this->allowsMultiple(),
            'acceptAttribute' => $this->accept === 'image'
                ? 'image/jpeg,image/png,image/webp,image/gif'
                : 'image/jpeg,image/png,image/webp,image/gif,application/pdf',
        ]);
    }

    private function currentFolder(): ?MediaFolder
    {
        return $this->folderId !== null ? MediaFolder::find($this->folderId) : null;
    }

    private function nameTaken(string $name, ?int $parentId, ?int $ignoreId = null): bool
    {
        $exists = MediaFolder::query()
            ->inFolder($parentId)
            ->where('name', $name)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            $this->addError('folderName', 'Đã có thư mục cùng tên ở đây.');
        }

        return $exists;
    }

    /**
     * Có từ khóa tìm kiếm: tìm trong mọi thư mục. Không có: chỉ file trong thư mục đang mở.
     */
    private function query(): Builder
    {
        return Media::query()
            ->when(blank($this->search), fn (Builder $q) => $this->folderId === null
                ? $q->whereNull('folder_id')
                : $q->where('folder_id', $this->folderId))
            ->when($this->accept === 'image' || $this->type === 'image', fn (Builder $q) => $q->where('mime_type', 'like', 'image/%'))
            ->when($this->type === 'document', fn (Builder $q) => $q->where('mime_type', 'not like', 'image/%'))
            ->when(filled($this->search), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', '%'.$this->search.'%')
                ->orWhere('original_name', 'like', '%'.$this->search.'%')));
    }
}
