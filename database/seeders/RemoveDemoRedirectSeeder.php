<?php

namespace Database\Seeders;

use App\Models\Redirect;
use Illuminate\Database\Seeder;

/**
 * Xóa redirect mẫu (đường dẫn cũ chứa "mau-demo").
 *   php artisan db:seed --class=RemoveDemoRedirectSeeder
 */
class RemoveDemoRedirectSeeder extends Seeder
{
    public function run(): void
    {
        $count = Redirect::query()->where('old_url', 'like', '%mau-demo%')->delete();

        $this->command?->info("Đã xóa {$count} redirect mẫu.");
    }
}
