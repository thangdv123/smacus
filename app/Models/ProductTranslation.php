<?php

namespace App\Models;

use App\Models\Concerns\RedirectsOnSlugChange;
use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    use RedirectsOnSlugChange;

    /** Module 14: đổi slug → tự tạo redirect 301 (xem config/public_urls.php). */
    protected static string $publicUrlType = 'product';

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'description',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
