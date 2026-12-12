<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Thư mục ảo của thư viện media. parent_id = null là thư mục ở gốc.
 */
class MediaFolder extends Model
{
    protected $fillable = ['parent_id', 'name'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }

    /** @param  Builder<MediaFolder>  $query */
    public function scopeInFolder(Builder $query, ?int $parentId): void
    {
        $parentId === null ? $query->whereNull('parent_id') : $query->where('parent_id', $parentId);
    }

    /**
     * Các thư mục từ gốc đến thư mục này (để làm breadcrumb).
     *
     * @return Collection<int, MediaFolder>
     */
    public function ancestorsAndSelf(): Collection
    {
        $chain = collect([$this]);
        $current = $this;
        $guard = 0;

        while ($current->parent_id !== null && $guard++ < 50) {
            $current = $current->parent;

            if (! $current) {
                break;
            }

            $chain->prepend($current);
        }

        return $chain;
    }

    /** Tên chưa dùng trong thư mục cha: "Tên", "Tên (2)", "Tên (3)"… */
    public static function uniqueName(string $name, ?int $parentId, ?int $ignoreId = null): string
    {
        for ($i = 1; ; $i++) {
            $candidate = $i === 1 ? $name : "{$name} ({$i})";

            $exists = static::query()
                ->inFolder($parentId)
                ->where('name', $candidate)
                ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }
    }

    /**
     * Danh sách phẳng mọi thư mục theo dạng cây, tên kèm đường dẫn: "Sản phẩm / Tấm ốp".
     *
     * @return array<int, string>
     */
    public static function treeOptions(): array
    {
        $all = static::query()->orderBy('name')->get(['id', 'parent_id', 'name'])->groupBy('parent_id');
        $options = [];

        $walk = function (?int $parentId, string $prefix, int $depth) use (&$walk, &$options, $all): void {
            if ($depth > 50) {
                return;
            }

            foreach ($all->get($parentId ?? '', collect()) as $folder) {
                $label = $prefix === '' ? $folder->name : "{$prefix} / {$folder->name}";
                $options[$folder->id] = $label;
                $walk($folder->id, $label, $depth + 1);
            }
        };

        $walk(null, '', 0);

        return $options;
    }
}
