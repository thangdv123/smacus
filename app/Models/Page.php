<?php

namespace App\Models;

use App\Models\Concerns\HasFaqs;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Trang tĩnh. Trang hệ thống (có key) không xóa được, code lấy theo key: Page::system('about').
 */
class Page extends Model implements TranslatableContract
{
    use HasFaqs;
    use SoftDeletes;
    use Translatable;

    /**
     * Trang hệ thống: key => [tên Việt, tên Anh, slug vi, slug en, mô tả cho admin].
     * Tên/slug chỉ là mặc định khi tạo, admin sửa được (key thì không).
     */
    public const SYSTEM_PAGES = [
        'about' => ['Giới thiệu', 'About us', 'gioi-thieu', 'about-us', 'Giới thiệu nhà máy, năng lực sản xuất.'],
        'contact' => ['Liên hệ', 'Contact us', 'lien-he', 'contact-us', 'Trang liên hệ (có form yêu cầu báo giá).'],
        'oem' => ['Gia công OEM', 'OEM / Private label', 'gia-cong-oem', 'oem-private-label', 'Dịch vụ OEM / private label (chủ yếu cho khách xuất khẩu).'],
        'export' => ['Xuất khẩu', 'Export', 'xuat-khau', 'export', 'Thông tin xuất khẩu cho nhà nhập khẩu, nhà phân phối.'],
        'quality' => ['Chất lượng', 'Quality', 'chat-luong', 'quality', 'Quy trình kiểm soát chất lượng, chứng nhận (chỉ ghi thông tin thật).'],
        'dealer' => ['Đăng ký đại lý', 'Become a dealer', 'dang-ky-dai-ly', 'become-a-dealer', 'Chính sách đại lý, form đăng ký đại lý.'],
        'pricing' => ['Bảng giá', 'Pricing', 'bang-gia', 'pricing', 'Thông tin giá / cách nhận báo giá.'],
        'privacy' => ['Chính sách bảo mật', 'Privacy policy', 'chinh-sach-bao-mat', 'privacy-policy', 'Bắt buộc: checkbox đồng ý ở các form dẫn tới trang này.'],
    ];

    /** @var list<string> Các trường lưu trong bảng page_translations */
    public $translatedAttributes = [
        'title',
        'slug',
        'content',
        'seo_title',
        'seo_description',
        'is_published',
    ];

    protected $fillable = ['key', 'og_image_id'];

    protected static function booted(): void
    {
        // Chốt chặn cuối: trang hệ thống không bao giờ bị xóa (kể cả xóa mềm).
        static::deleting(fn (Page $page): bool => ! $page->isSystem());

        // Không đổi key sau khi tạo (code tham chiếu theo key).
        static::updating(function (Page $page): void {
            if ($page->isDirty('key')) {
                $page->key = $page->getOriginal('key');
            }
        });
    }

    public function isSystem(): bool
    {
        return filled($this->key);
    }

    public function systemDescription(): ?string
    {
        return self::SYSTEM_PAGES[$this->key][4] ?? null;
    }

    public static function system(string $key): ?self
    {
        return static::query()->where('key', $key)->first();
    }
}
