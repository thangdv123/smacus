<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cây cha/con qua cột parent_id (danh mục sản phẩm, danh mục tin…).
 * Model cần dùng Translatable (tên lấy từ bản dịch vi) và SoftDeletes.
 */
trait HasTree
{
    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id');
    }

    /**
     * Các nút theo thứ tự cây (cha rồi tới con), kèm độ sâu và nhãn đường dẫn "Cha / Con".
     * Nút có cha đang ở thùng rác thì coi như nút gốc (để không bị mất khỏi danh sách).
     *
     * @return array<int, array{depth: int, label: string}>
     */
    public static function treeNodes(bool $withTrashed = false): array
    {
        $nodes = static::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $ids = $nodes->modelKeys();
        $byParent = $nodes->groupBy(fn ($node): string => in_array($node->parent_id, $ids, true) ? (string) $node->parent_id : '');
        $result = [];

        $walk = function (?int $parentId, string $prefix, int $depth) use (&$walk, &$result, $byParent): void {
            if ($depth > 20) {
                return;
            }

            foreach ($byParent->get((string) $parentId, collect()) as $node) {
                $name = $node->translate('vi')?->name ?? "#{$node->getKey()}";
                $label = $prefix === '' ? $name : "{$prefix} / {$name}";
                $result[$node->getKey()] = ['depth' => $depth, 'label' => $label];
                $walk($node->getKey(), $label, $depth + 1);
            }
        };

        $walk(null, '', 0);

        return $result;
    }

    /**
     * Cho ô chọn: [id => "Cha / Con"].
     *
     * @return array<int, string>
     */
    public static function treeOptions(): array
    {
        return array_map(fn (array $node): string => $node['label'], static::treeNodes());
    }

    /**
     * Sắp xếp truy vấn theo thứ tự cây (MySQL FIELD()).
     */
    public static function orderByTree(Builder $query, array $orderedIds): Builder
    {
        if ($orderedIds === []) {
            return $query->orderBy('sort_order');
        }

        $table = $query->getModel()->getTable();

        return $query->orderByRaw("FIELD({$table}.id, ".implode(',', array_map('intval', $orderedIds)).')');
    }

    /**
     * Id của mọi nút con, cháu… (để không chọn chúng làm cha).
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
