<?php

namespace Database\Seeders;

use App\Enums\HomeBlockType;
use App\Models\HomeBlock;
use App\Models\Media;
use Illuminate\Database\Seeder;

/**
 * Khối trang chủ MẪU để xem bố cục. Tiêu đề bắt đầu bằng "[MẪU]" / "[SAMPLE]" — PHẢI thay bằng nội dung thật
 * (đặc biệt "Khách hàng nói gì": chỉ đăng nhận xét thật, có sự đồng ý của khách).
 * Chạy lại không nhân đôi. Xóa: php artisan db:seed --class=RemoveDemoHomeBlockSeeder
 */
class DemoHomeBlockSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [HomeBlockType::Step, 'chat', 'Tư vấn & chọn mẫu', 'Consultation & samples'],
            [HomeBlockType::Step, 'doc', 'Báo giá & xác nhận đơn', 'Quotation & order confirmation'],
            [HomeBlockType::Step, 'truck', 'Sản xuất & giao hàng', 'Production & delivery'],
            [HomeBlockType::Feature, 'factory', 'Điểm mạnh 1', 'Strength 1'],
            [HomeBlockType::Feature, 'swatch', 'Điểm mạnh 2', 'Strength 2'],
            [HomeBlockType::Feature, 'check-badge', 'Điểm mạnh 3', 'Strength 3'],
            [HomeBlockType::Feature, 'globe', 'Điểm mạnh 4', 'Strength 4'],
            [HomeBlockType::Testimonial, null, 'Tên khách hàng 1', 'Customer name 1'],
            [HomeBlockType::Testimonial, null, 'Tên khách hàng 2', 'Customer name 2'],
        ];

        $created = 0;
        foreach ($rows as [$type, $icon, $vi, $en]) {
            $title = "[MẪU] {$vi}";
            if (HomeBlock::query()->where('type', $type)->whereTranslation('title', $title)->exists()) {
                continue;
            }

            $block = new HomeBlock(['type' => $type, 'icon' => $icon]);
            $isTestimonial = $type === HomeBlockType::Testimonial;
            $block->translateOrNew('vi')->fill([
                'title' => $title,
                'subtitle' => $isTestimonial ? '[MẪU] Chức vụ, công ty' : null,
                'content' => $isTestimonial
                    ? '[MẪU] Nội dung nhận xét của khách hàng. Chỉ đăng nhận xét thật, có sự đồng ý của khách.'
                    : '[MẪU] Mô tả ngắn 1–2 câu — thay bằng nội dung thật.',
            ]);
            $block->translateOrNew('en')->fill([
                'title' => "[SAMPLE] {$en}",
                'subtitle' => $isTestimonial ? '[SAMPLE] Position, company' : null,
                'content' => $isTestimonial
                    ? '[SAMPLE] Customer review text. Only publish real reviews with the customer\'s consent.'
                    : '[SAMPLE] Short 1–2 sentence description — replace with real content.',
            ]);
            $block->save();
            $created++;
        }

        $created += $this->slides();

        $this->command?->info("Đã tạo {$created} khối trang chủ mẫu.");
    }

    /**
     * 3 slide banner MẪU, dùng ảnh đã có trong thư viện media (tìm theo tên file gốc; không có ảnh thì bỏ qua).
     * Chữ trên slide là [MẪU] — thay bằng thông điệp thật trong Nội dung → Khối trang chủ.
     */
    private function slides(): int
    {
        $rows = [
            ['tu-bep-40-1024x683.webp', 'Tấm ốp nội thất', 'Không gian bếp hiện đại', 'Interior wall panels', 'Modern kitchen spaces'],
            ['mẫu phòng ngủ có giường sàn hộc kéo hiện đại tiện lợi (1).jpg', 'Giải pháp nội thất', 'Phòng ngủ ấm cúng', 'Interior solutions', 'Cozy bedrooms'],
            ['ANH-CHUP-ECO-8-scaled.jpg', 'Sản phẩm', 'Đa dạng mẫu mã, màu sắc', 'Products', 'A wide range of designs and colors'],
        ];

        $created = 0;
        foreach ($rows as $i => [$file, $eyebrowVi, $vi, $eyebrowEn, $en]) {
            $title = "[MẪU] {$vi}";
            $media = Media::query()->where('original_name', $file)->first();
            if (! $media || HomeBlock::query()->where('type', HomeBlockType::Slide)->whereTranslation('title', $title)->exists()) {
                continue;
            }

            $block = new HomeBlock(['type' => HomeBlockType::Slide, 'media_id' => $media->id, 'sort_order' => $i + 1]);
            $block->translateOrNew('vi')->fill([
                'title' => $title,
                'subtitle' => $eyebrowVi,
                'content' => '[MẪU] Mô tả ngắn 1–2 câu cho slide — thay bằng thông điệp thật của công ty.',
            ]);
            $block->translateOrNew('en')->fill([
                'title' => "[SAMPLE] {$en}",
                'subtitle' => $eyebrowEn,
                'content' => '[SAMPLE] Short 1–2 sentence slide message — replace with the company\'s real message.',
            ]);
            $block->save();
            $created++;
        }

        return $created;
    }
}
