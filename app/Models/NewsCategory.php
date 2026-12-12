<?php

namespace App\Models;

use App\Models\Concerns\HasTree;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Danh mục tin tức: Tin tức / News → Kiến thức / Guides, Công trình / Projects, Ứng dụng / Applications…
 */
class NewsCategory extends Model implements TranslatableContract
{
    use HasTree;
    use SoftDeletes;
    use Translatable;

    /** @var list<string> Các trường lưu trong bảng news_category_translations */
    public $translatedAttributes = [
        'name',
        'slug',
        'description',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    protected $fillable = ['parent_id', 'sort_order', 'is_active', 'og_image_id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'news_category_id');
    }

    /** Còn bài viết (kể cả trong thùng rác) thì không được xóa hẳn. */
    public function hasPosts(): bool
    {
        return $this->posts()->withTrashed()->exists();
    }
}
