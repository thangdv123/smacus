<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductCategory extends Model implements TranslatableContract
{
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

    protected $fillable = ['parent_id', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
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

    /**
     * Danh mục kèm đường dẫn cha: "Tấm ốp / Tấm ốp nano" (dùng cho ô chọn danh mục).
     *
     * @return array<int, string>
     */
    public static function treeOptions(): array
    {
        $categories = static::query()->with('translations')->orderBy('sort_order')->get();
        $ids = $categories->modelKeys();
        // Danh mục có cha đang ở thùng rác thì coi như danh mục gốc (để không bị mất khỏi danh sách).
        $all = $categories->groupBy(fn (self $c): string => in_array($c->parent_id, $ids, true) ? (string) $c->parent_id : '');
        $options = [];

        $walk = function (?int $parentId, string $prefix, int $depth) use (&$walk, &$options, $all): void {
            if ($depth > 20) {
                return;
            }

            foreach ($all->get((string) $parentId, collect()) as $category) {
                $name = $category->translate('vi')?->name ?? "#{$category->getKey()}";
                $label = $prefix === '' ? $name : "{$prefix} / {$name}";
                $options[$category->getKey()] = $label;
                $walk($category->getKey(), $label, $depth + 1);
            }
        };

        $walk(null, '', 0);

        return $options;
    }

    /**
     * Id của mọi danh mục con, cháu… (để không chọn chúng làm danh mục cha).
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $parentIds = [$this->getKey()];

        while ($parentIds !== []) {
            $parentIds = static::withTrashed()
                ->whereIn('parent_id', $parentIds)
                ->whereNotIn('id', $ids)
                ->pluck('id')
                ->all();
            $ids = [...$ids, ...$parentIds];
        }

        return $ids;
    }
}
