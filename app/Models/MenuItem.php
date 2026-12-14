<?php

namespace App\Models;

use App\Enums\MenuItemType;
use App\Support\PublicUrl;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

class MenuItem extends Model implements TranslatableContract
{
    use Translatable;

    /** Số cấp tối đa: mục cấp 1 → mục con → mục cháu. */
    public const MAX_DEPTH = 3;

    public $translatedAttributes = ['label', 'url', 'is_visible'];

    protected $fillable = [
        'menu_id',
        'parent_id',
        'type',
        'linkable_type',
        'linkable_id',
        'open_in_new_tab',
        'show_children',
        'sort_order',
        'is_active',
    ];

    protected $attributes = [
        'open_in_new_tab' => false,
        'show_children' => false,
        'sort_order' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => MenuItemType::class,
            'open_in_new_tab' => 'boolean',
            'show_children' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item) {
            $class = $item->type?->linkableClass();

            if ($class === null) {
                $item->linkable_type = null;
                $item->linkable_id = null;
            } else {
                $item->linkable_type = Relation::getMorphAlias($class);
            }

            if (! $item->type?->canShowChildren()) {
                $item->show_children = false;
            }
        });

        // Mục mới nằm cuối nhóm cùng cấp.
        static::creating(function (MenuItem $item) {
            if (! $item->sort_order) {
                $item->sort_order = (int) static::query()
                    ->where('menu_id', $item->menu_id)
                    ->where('parent_id', $item->parent_id)
                    ->max('sort_order') + 1;
            }
        });

        // Xóa mục cha: mục con chuyển lên cấp của mục cha (giống WordPress).
        static::deleting(function (MenuItem $item) {
            static::query()->where('parent_id', $item->getKey())->update(['parent_id' => $item->parent_id]);
        });
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** Mục được trỏ tới đã bị xóa (hoặc nằm trong thùng rác). */
    public function isBroken(): bool
    {
        if (! $this->type?->needsTarget()) {
            return false;
        }

        $target = $this->linkable;

        return ! $target || (method_exists($target, 'trashed') && $target->trashed());
    }

    /** Tên (bản Việt) của mục được trỏ tới — cho admin. */
    public function targetName(): ?string
    {
        $target = $this->linkable;
        if (! $target) {
            return null;
        }

        $translation = $target->translate('vi', false);
        $name = $translation?->name ?? $translation?->title ?? "#{$target->getKey()}";

        return $target instanceof Product ? "{$target->code} — {$name}" : $name;
    }

    /** Tên hiển thị trong admin (bản Việt, có tên tự động). */
    public function adminLabel(): string
    {
        return $this->translate('vi', false)?->label
            ?: ($this->type?->defaultLabel('vi') ?? $this->targetName() ?? '(chưa đặt tên)');
    }

    /**
     * Mục menu đã xử lý cho một ngôn ngữ; null = không hiện ở ngôn ngữ đó.
     *
     * @return array{label: string, url: string, new_tab: bool, type: string}|null
     */
    public function resolve(string $locale): ?array
    {
        if (! $this->is_active || ! $this->type) {
            return null;
        }

        $translation = $this->translate($locale, false);

        if ($translation && ! $translation->is_visible) {
            return null;
        }

        $label = $translation?->label;

        if ($this->type === MenuItemType::Custom) {
            $url = $translation?->url;
        } elseif ($this->type->needsTarget()) {
            $target = $this->linkable ? static::resolveTarget($this->linkable, $locale, $this->type->urlKey()) : null;
            if (! $target) {
                return null;
            }
            $url = $target['url'];
            $label = filled($label) ? $label : $target['label'];
        } else {
            $url = PublicUrl::path($this->type->urlKey(), $locale);
            $label = filled($label) ? $label : $this->type->defaultLabel($locale);
        }

        if (blank($url) || blank($label)) {
            return null;
        }

        return [
            'label' => $label,
            'url' => $url,
            'new_tab' => $this->open_in_new_tab,
            'type' => $this->type->value,
        ];
    }

    /**
     * Danh mục con tự liệt kê (bật "Tự hiện danh mục con").
     *
     * @return list<array{label: string, url: string, new_tab: bool, type: string, children: array}>
     */
    public function autoChildren(string $locale, int $levels = 1): array
    {
        [$class, $parentId, $type] = match ($this->type) {
            MenuItemType::ProductsIndex => [ProductCategory::class, null, MenuItemType::ProductCategory],
            MenuItemType::ProductCategory => [ProductCategory::class, $this->linkable_id, MenuItemType::ProductCategory],
            MenuItemType::NewsIndex => [NewsCategory::class, null, MenuItemType::NewsCategory],
            MenuItemType::NewsCategory => [NewsCategory::class, $this->linkable_id, MenuItemType::NewsCategory],
            default => [null, null, null],
        };

        if (! $class || $levels < 1) {
            return [];
        }

        // Nạp cả cây 1 lần, dựng các cấp con trong bộ nhớ.
        $byParent = $class::query()
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Model $c): string => (string) $c->parent_id);

        $build = function (?int $parent, int $levelsLeft) use (&$build, $byParent, $locale, $type): array {
            return $byParent->get((string) $parent, collect())
                ->map(function (Model $category) use ($build, $levelsLeft, $locale, $type): ?array {
                    $target = static::resolveTarget($category, $locale, $type->urlKey());

                    return $target ? $target + [
                        'new_tab' => false,
                        'type' => $type->value,
                        'children' => $levelsLeft > 1 ? $build($category->getKey(), $levelsLeft - 1) : [],
                    ] : null;
                })
                ->filter()
                ->values()
                ->all();
        };

        $nodes = $build($parentId, $levels);

        // Trang tổng (Sản phẩm / Tin tức) mà chỉ có 1 danh mục gốc (vd. "Tin tức" → Kiến thức, Công trình…):
        // bỏ danh mục gốc trùng ý với trang tổng, đưa các danh mục con lên luôn.
        if ($parentId === null && count($nodes) === 1 && $nodes[0]['children']) {
            $root = $byParent->get('')->first(fn (Model $c): bool => static::resolveTarget($c, $locale, $type->urlKey()) !== null);

            return $build($root->getKey(), $levels);
        }

        return $nodes;
    }
    /**
     * Tên + URL của trang / danh mục / sản phẩm / bài viết nếu đang hiển thị công khai ở ngôn ngữ đó.
     *
     * @return array{label: string, url: string}|null
     */
    public static function resolveTarget(Model $target, string $locale, string $urlKey): ?array
    {
        if (method_exists($target, 'trashed') && $target->trashed()) {
            return null;
        }

        if (array_key_exists('is_active', $target->getAttributes()) && ! $target->is_active) {
            return null;
        }

        if ($target instanceof Post && (! $target->published_at || $target->published_at->isFuture())) {
            return null;
        }

        $translation = $target->translate($locale, false);

        if (! $translation || ! $translation->is_published || blank($translation->slug)) {
            return null;
        }

        $url = PublicUrl::path($urlKey, $locale, $translation->slug);

        return $url ? ['label' => $translation->name ?? $translation->title, 'url' => $url] : null;
    }
}
