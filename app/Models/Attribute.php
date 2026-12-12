<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Thuộc tính sản phẩm (Chất liệu / Material, Size, Độ dày, MOQ…). Không có đơn vị.
 */
class Attribute extends Model implements TranslatableContract
{
    use Translatable;

    /** @var list<string> */
    public $translatedAttributes = ['name'];

    protected $fillable = ['sort_order'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function productValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    /** Đang được sản phẩm nào dùng (kể cả sản phẩm trong thùng rác) thì không cho xóa. */
    public function isInUse(): bool
    {
        return $this->productValues()->exists();
    }
}
