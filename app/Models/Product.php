<?php

namespace App\Models;

use App\Models\Concerns\HasFaqs;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model implements TranslatableContract
{
    use HasFaqs;
    use SoftDeletes;
    use Translatable;

    /** @var list<string> Các trường lưu trong bảng product_translations */
    public $translatedAttributes = [
        'name',
        'slug',
        'short_description',
        'description',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    protected $fillable = ['product_category_id', 'code', 'is_featured', 'sort_order', 'is_active', 'og_image_id'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        // withTrashed: sản phẩm vẫn hiện tên danh mục dù danh mục đang ở thùng rác.
        return $this->belongsTo(ProductCategory::class, 'product_category_id')->withTrashed();
    }

    /** Gallery, theo thứ tự sắp xếp. */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function coverImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_cover', true);
    }

    /** Thuộc tính (Size = 18mm…), theo thứ tự sắp xếp. */
    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class)->orderBy('sort_order');
    }

    /** Bài viết có liên kết tới sản phẩm này. */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /** Catalogue / spec sheet gắn với sản phẩm. */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderBy("sort_order");
    }
}
