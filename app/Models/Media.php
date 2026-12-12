<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Một file trong thư viện media (ảnh WebP đã xử lý, hoặc PDF).
 */
class Media extends Model implements TranslatableContract
{
    use Translatable;

    /** Kích thước sinh thêm cho ảnh: tên => cạnh dài tối đa (px). */
    public const VARIANTS = ['thumb' => 300, 'medium' => 768, 'large' => 1600];

    /** Cạnh dài tối đa của ảnh gốc sau khi chuyển WebP. */
    public const MAX_DIMENSION = 2560;

    protected $table = 'media';

    /** @var list<string> */
    public $translatedAttributes = ['alt'];

    /** @var list<int> Dùng nội bộ khi xóa (không phải cột database). */
    public array $coverProductIds = [];

    protected $fillable = [
        'folder_id',
        'disk',
        'directory',
        'filename',
        'original_name',
        'title',
        'mime_type',
        'size',
        'width',
        'height',
        'variants',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Xóa bản ghi thì xóa luôn file gốc và các kích thước.
        // Sản phẩm đang dùng ảnh này làm ảnh đại diện (dòng gallery bị xóa theo khóa ngoại).
        static::deleting(function (Media $media): void {
            $media->coverProductIds = ProductImage::query()
                ->where('media_id', $media->getKey())
                ->where('is_cover', true)
                ->pluck('product_id')
                ->all();
        });

        static::deleted(function (Media $media): void {
            Storage::disk($media->disk)->delete($media->allPaths());

            // Chuyển ảnh đại diện sang ảnh đầu tiên còn lại trong gallery.
            foreach ($media->coverProductIds as $productId) {
                ProductImage::query()
                    ->where('product_id', $productId)
                    ->orderBy('sort_order')
                    ->first()
                    ?->update(['is_cover' => true]);
            }
        });
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function path(): string
    {
        return $this->directory.'/'.$this->filename;
    }

    /** @return list<string> */
    public function allPaths(): array
    {
        return array_values(array_unique([$this->path(), ...array_values($this->variants ?? [])]));
    }

    /**
     * URL của file; $variant = thumb / medium / large (không có thì dùng ảnh gốc).
     */
    public function url(?string $variant = null): string
    {
        $path = $variant ? ($this->variants[$variant] ?? $this->path()) : $this->path();

        return Storage::disk($this->disk)->url($path);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function displayName(): string
    {
        return $this->title ?: $this->original_name;
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    /**
     * Dữ liệu gọn gửi cho ô chọn media (MediaPicker).
     *
     * @return array{id: int, url: string|null, name: string, is_image: bool, extension: string}
     */
    public function toPickerItem(): array
    {
        return [
            'id' => $this->getKey(),
            'url' => $this->isImage() ? $this->url('thumb') : null,
            'name' => $this->displayName(),
            'is_image' => $this->isImage(),
            'extension' => strtoupper(pathinfo($this->filename, PATHINFO_EXTENSION)),
            // Dùng khi chèn ảnh vào nội dung (CKEditor): bản large, alt tiếng Việt.
            // Đường dẫn tương đối (/uploads/...) để không phụ thuộc domain khi deploy.
            'insert_url' => $this->isImage() ? parse_url($this->url('large'), PHP_URL_PATH) : null,
            'alt' => $this->isImage() ? (string) $this->translate('vi', false)?->alt : null,
        ];
    }
}
