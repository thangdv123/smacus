<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * File khách gửi kèm lead. Lưu ở disk riêng tư, chỉ tải được khi đã đăng nhập admin.
 */
class LeadAttachment extends Model
{
    protected $fillable = ['lead_id', 'disk', 'path', 'original_name', 'mime_type', 'size'];

    protected static function booted(): void
    {
        static::deleted(fn (LeadAttachment $file) => Storage::disk($file->disk)->delete($file->path));
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    public function downloadUrl(): string
    {
        return route('filament.admin.lead-attachments.download', $this);
    }
}
