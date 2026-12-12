<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bài viết (tin tức, kiến thức, công trình…). Mỗi bản dịch có trạng thái xuất bản riêng.
 */
class Post extends Model implements TranslatableContract
{
    use SoftDeletes;
    use Translatable;

    /** @var list<string> Các trường lưu trong bảng post_translations */
    public $translatedAttributes = [
        'title',
        'slug',
        'excerpt',
        'content',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    protected $fillable = ['news_category_id', 'cover_image_id', 'og_image_id', 'published_at'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'news_category_id')->withTrashed();
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_image_id');
    }

    /** Sản phẩm liên quan (liên kết nội bộ). */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
