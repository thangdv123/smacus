<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ảnh trong gallery sản phẩm. Alt riêng theo sản phẩm; trống thì dùng alt của media.
 */
class ProductImage extends Model implements TranslatableContract
{
    use Translatable;

    /** @var list<string> */
    public $translatedAttributes = ['alt'];

    protected $fillable = ['product_id', 'media_id', 'is_cover', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** Alt hiển thị: alt riêng của sản phẩm, trống thì lấy alt của media. */
    public function altFor(string $locale): ?string
    {
        return $this->translate($locale, false)?->alt
            ?: $this->media?->translate($locale, false)?->alt;
    }
}
