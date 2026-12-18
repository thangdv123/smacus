<?php

namespace App\Models;

use App\Models\Concerns\HasFaqs;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use App\Models\Concerns\HasTree;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductCategory extends Model implements TranslatableContract
{
    use HasFaqs;
    use HasTree;
    use SoftDeletes;
    use Translatable;

    /** @var list<string> Các trường lưu trong bảng product_category_translations */
    public $translatedAttributes = [
        'name',
        'slug',
        'description',
        'seo_title',
        'seo_description',
        'og_image_id',
        'is_published',
    ];

    protected $fillable = ['parent_id', 'image_id', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Ảnh đại diện (dùng chung VI/EN): băng chuyền trang chủ + ảnh chia sẻ dự phòng. */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_category_id');
    }

    /** Còn sản phẩm (kể cả trong thùng rác) thì không được xóa hẳn. */
    public function hasProducts(): bool
    {
        return $this->products()->withTrashed()->exists();
    }
}
