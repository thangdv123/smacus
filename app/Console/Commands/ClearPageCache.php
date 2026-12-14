<?php

namespace App\Console\Commands;

use App\Support\PageCache;
use Illuminate\Console\Command;

/** Xóa cache toàn trang public (P8). Tự chạy trong `php artisan optimize` / `optimize:clear`. */
class ClearPageCache extends Command
{
    protected $signature = 'page-cache:clear';

    protected $description = 'Xóa cache toàn trang public (HTML đã lưu của /vi, /en)';

    public function handle(): int
    {
        PageCache::flush();
        $this->components->info('Đã xóa cache trang public.');

        return self::SUCCESS;
    }
}
