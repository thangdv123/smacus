<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Menu (vị trí hiển thị). Giao diện public lấy cây menu đã lọc theo ngôn ngữ bằng Menu::tree('header', 'vi').
 */
class Menu extends Model
{
    /** Menu hệ thống (giao diện public dùng theo key): không xóa, không đổi key. Tạo bằng MenuSeeder. */
    public const SYSTEM_MENUS = [
        'header' => [
            'name' => 'Menu chính (đầu trang)',
            'description' => 'Thanh menu trên cùng mọi trang. Mục con hiện thành menu thả xuống.',
        ],
        'footer' => [
            'name' => 'Menu chân trang',
            'description' => 'Các liên kết ở chân trang (giới thiệu, chính sách, liên hệ…).',
        ],
    ];

    protected $fillable = ['key', 'name'];

    protected static function booted(): void
    {
        static::deleting(fn (Menu $menu) => $menu->isSystem() ? false : null);

        static::updating(function (Menu $menu) {
            if (array_key_exists($menu->getOriginal('key'), self::SYSTEM_MENUS)) {
                $menu->key = $menu->getOriginal('key');
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function isSystem(): bool
    {
        return array_key_exists((string) $this->key, self::SYSTEM_MENUS);
    }

    public function systemDescription(): ?string
    {
        return self::SYSTEM_MENUS[$this->key]['description'] ?? null;
    }

    /**
     * Cây menu cho một ngôn ngữ, đã bỏ mục ẩn / chưa xuất bản / hỏng.
     *
     * @return list<array{label: string, url: string, new_tab: bool, type: string, children: array}>
     */
    public static function tree(string $key, string $locale): array
    {
        $menu = static::query()->where('key', $key)->first();

        if (! $menu) {
            return [];
        }

        $items = $menu->items()
            ->with(['translations', 'linkable.translations'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return static::buildTree($items->groupBy(fn (MenuItem $item): string => (string) $item->parent_id), '', $locale, 0);
    }

    private static function buildTree(Collection $byParent, string $parentKey, string $locale, int $depth): array
    {
        $nodes = [];

        foreach ($byParent->get($parentKey, collect()) as $item) {
            $node = $item->resolve($locale);

            // Mục cha bị ẩn thì ẩn luôn các mục con.
            if (! $node) {
                continue;
            }

            $children = [];
            if ($depth + 1 < MenuItem::MAX_DEPTH) {
                $children = static::buildTree($byParent, (string) $item->getKey(), $locale, $depth + 1);

                if ($item->show_children) {
                    $children = [...$children, ...$item->autoChildren($locale, MenuItem::MAX_DEPTH - $depth - 1)];
                }
            }

            $node['children'] = $children;
            $nodes[] = $node;
        }

        return $nodes;
    }
}
