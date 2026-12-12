<?php

namespace Database\Seeders;

use App\Models\Lead;
use Illuminate\Database\Seeder;

/**
 * Xóa lead mẫu (tên bắt đầu bằng "[MẪU]" hoặc "[SAMPLE]").
 *   php artisan db:seed --class=RemoveDemoLeadSeeder
 */
class RemoveDemoLeadSeeder extends Seeder
{
    public function run(): void
    {
        $leads = Lead::query()
            ->where(fn ($q) => $q->where('name', 'like', '[MẪU]%')->orWhere('name', 'like', '[SAMPLE]%'))
            ->get();

        $leads->each->delete();

        if ($leads->isNotEmpty()) {
            $this->command?->info("Đã xóa {$leads->count()} lead mẫu.");
        }
    }
}
