<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Tài liệu tải về (catalogue / spec sheet). Mỗi tài liệu thuộc 1 ngôn ngữ; file từ thư viện media.
 * Link tải công khai: route('documents.download', $document) — đếm lượt tải.
 */
class Document extends Model
{
    public const TYPES = [
        'catalogue' => 'Catalogue',
        'spec_sheet' => 'Spec sheet (bảng thông số)',
    ];

    public const LOCALES = [
        'vi' => 'Tiếng Việt',
        'en' => 'English',
    ];

    protected $fillable = ['type', 'locale', 'title', 'media_id', 'product_id', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'download_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNotNull('media_id');
    }

    public function hasFile(): bool
    {
        return $this->media !== null && Storage::disk($this->media->disk)->exists($this->media->path());
    }

    public function downloadUrl(): string
    {
        return route('documents.download', $this);
    }
}
