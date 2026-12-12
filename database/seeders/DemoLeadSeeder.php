<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 15 lead MẪU để thử danh sách / bộ lọc / CSV. Tên có tiền tố [MẪU] / [SAMPLE],
 * SĐT/email giả (example.com). Không bắn thông báo chuông.
 *
 *   php artisan db:seed --class=DemoLeadSeeder        (tạo lại)
 *   php artisan db:seed --class=RemoveDemoLeadSeeder  (xóa)
 */
class DemoLeadSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->where('code', 'like', DemoCatalogSeeder::CODE_PREFIX.'%')->pluck('id')->all();

        // [ngôn ngữ, loại, trạng thái, số ngày trước]
        $rows = [
            ['vi', LeadType::Quote, LeadStatus::New, 0],
            ['vi', LeadType::Quote, LeadStatus::New, 0],
            ['en', LeadType::ExportRfq, LeadStatus::New, 1],
            ['vi', LeadType::Dealer, LeadStatus::New, 1],
            ['vi', LeadType::Quote, LeadStatus::Contacted, 2],
            ['en', LeadType::Sample, LeadStatus::Contacted, 3],
            ['vi', LeadType::Quote, LeadStatus::Quoted, 4],
            ['en', LeadType::Oem, LeadStatus::Quoted, 5],
            ['vi', LeadType::Dealer, LeadStatus::Contacted, 6],
            ['en', LeadType::ExportRfq, LeadStatus::Quoted, 8],
            ['vi', LeadType::Quote, LeadStatus::Won, 10],
            ['en', LeadType::ExportRfq, LeadStatus::Won, 12],
            ['vi', LeadType::Quote, LeadStatus::Lost, 15],
            ['en', LeadType::Sample, LeadStatus::Lost, 18],
            ['vi', LeadType::Quote, LeadStatus::Spam, 20],
        ];

        Lead::$muteNotifications = true;

        DB::transaction(function () use ($rows, $products): void {
            (new RemoveDemoLeadSeeder)->run();

            foreach ($rows as $i => [$locale, $type, $status, $daysAgo]) {
                $n = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                $vi = $locale === 'vi';
                $createdAt = now()->subDays($daysAgo)->subHours($i)->startOfMinute();

                $lead = new Lead([
                    'locale' => $locale,
                    'type' => $type,
                    'status' => $status,
                    'name' => $vi ? "[MẪU] Khách hàng {$n}" : "[SAMPLE] Customer {$n}",
                    'company' => $type === LeadType::Quote ? null : ($vi ? "[MẪU] Công ty {$n}" : "[SAMPLE] Company {$n} LLC"),
                    'company_website' => $vi ? null : "https://example.com/{$n}",
                    'phone' => $vi ? '09000000'.$n : '+1 555 0100 '.$n,
                    'email' => $vi ? null : "sample{$n}@example.com",
                    'country' => $vi ? 'Việt Nam' : '[SAMPLE] United States',
                    'province_state' => $vi ? '[MẪU] Tỉnh/Thành' : '[SAMPLE] State',
                    'product_id' => $products === [] ? null : $products[$i % count($products)],
                    'product_interest' => $vi ? null : '[SAMPLE] Product of interest',
                    'quantity' => $vi ? null : '[SAMPLE] quantity',
                    'destination_port' => $type === LeadType::ExportRfq ? '[SAMPLE] Port' : null,
                    'incoterm' => $type === LeadType::ExportRfq ? 'FOB' : null,
                    'message' => $vi ? '[MẪU] Nội dung khách gửi để thử.' : '[SAMPLE] Customer message for testing.',
                    'consent' => true,
                    'source_url' => $vi ? '/vi/[mau]' : '/en/[sample]',
                    'utm_source' => $i % 3 === 0 ? 'google' : null,
                    'utm_medium' => $i % 3 === 0 ? 'cpc' : null,
                    'ip' => '127.0.0.1',
                    'user_agent' => '[MẪU] seeder',
                ]);
                $lead->created_at = $createdAt;
                $lead->updated_at = $createdAt;

                if (in_array($status, [LeadStatus::Quoted, LeadStatus::Won, LeadStatus::Lost], true)) {
                    $lead->quoted_at = $createdAt->copy()->addDay();
                }

                $lead->save();
            }
        });

        Lead::$muteNotifications = false;

        $this->command?->info('Đã tạo 15 lead mẫu.');
    }
}
