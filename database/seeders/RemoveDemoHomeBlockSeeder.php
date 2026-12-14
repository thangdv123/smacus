<?php

namespace Database\Seeders;

use App\Models\HomeBlock;
use Illuminate\Database\Seeder;

/** Xóa khối trang chủ mẫu (tiêu đề bản Việt bắt đầu bằng "[MẪU]"). */
class RemoveDemoHomeBlockSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = HomeBlock::query()->whereHas('translations', fn ($q) => $q->where('locale', 'vi')->where('title', 'like', '[MẪU]%'))->get();
        $blocks->each->delete();
        $this->command?->info("Đã xóa {$blocks->count()} khối trang chủ mẫu.");
    }
}
