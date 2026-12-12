<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Giá trị thuộc tính của sản phẩm. Bản vi bắt buộc, en tùy chọn (thiếu en thì hiển thị vi).
 */
class ProductAttributeValue extends Model implements TranslatableContract
{
    use Translatable;

    /** @var list<string> */
    public $translatedAttributes = ['value'];

    protected $fillable = ['product_id', 'attribute_id', 'sort_order'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    /** Giá trị hiển thị theo ngôn ngữ, thiếu thì dùng bản vi. */
    public function valueFor(string $locale): ?string
    {
        return $this->translate($locale, false)?->value
            ?: $this->translate('vi', false)?->value;
    }
}
