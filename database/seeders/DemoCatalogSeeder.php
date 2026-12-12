<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dữ liệu DEMO: 4 danh mục + 20 sản phẩm, ảnh lấy từ thư viện media có sẵn.
 *
 *   php artisan db:seed --class=DemoCatalogSeeder        (tạo lại demo)
 *   php artisan db:seed --class=RemoveDemoCatalogSeeder  (xóa demo)
 *
 * Mọi tên/giá trị đều có tiền tố [MẪU] / [SAMPLE]. KHÔNG phải thông số thật.
 * Chỉ đụng tới bản ghi demo (mã sản phẩm "MAU-…", slug danh mục "mau-…"), không sửa dữ liệu thật.
 */
class DemoCatalogSeeder extends Seeder
{
    public const CODE_PREFIX = 'MAU-';

    public const CATEGORY_SLUG_PREFIX = 'mau-demo-';

    /** Dòng hàng theo CLAUDE.md mục 6. */
    private const CATEGORIES = [
        'NANO' => ['vi' => 'Tấm ốp nano', 'en' => 'Nano wall panels'],
        'LAM' => ['vi' => 'Tấm lam sóng', 'en' => 'Fluted panels'],
        'TRAN' => ['vi' => 'Tấm ốp trần', 'en' => 'Ceiling panels'],
        'PHAO' => ['vi' => 'Phụ kiện phào nẹp', 'en' => 'Trims & moldings'],
    ];

    /** Kiểu mẫu (chỉ để tên demo dễ phân biệt, không phải thông số). */
    private const STYLES = [
        ['vi' => 'vân gỗ', 'en' => 'wood grain'],
        ['vi' => 'vân đá', 'en' => 'stone pattern'],
        ['vi' => 'màu trơn', 'en' => 'solid color'],
        ['vi' => 'vân vải', 'en' => 'fabric texture'],
        ['vi' => 'giả bê tông', 'en' => 'concrete look'],
    ];

    public function run(): void
    {
        $images = Media::query()->where('mime_type', 'like', 'image/%')->orderBy('id')->pluck('id')->all();

        if ($images === []) {
            $this->command?->warn('Thư viện media chưa có ảnh nào: sản phẩm demo sẽ không có gallery.');
        }

        DB::transaction(function () use ($images): void {
            (new RemoveDemoCatalogSeeder)->run();

            $attributes = $this->demoAttributes();
            $productIndex = 0;
            $categorySort = (int) ProductCategory::withTrashed()->max('sort_order');
            $productSort = (int) Product::withTrashed()->max('sort_order');

            foreach (self::CATEGORIES as $key => $names) {
                $category = new ProductCategory(['parent_id' => null, 'sort_order' => ++$categorySort, 'is_active' => true]);
                $this->translate($category, [
                    'vi' => [
                        'name' => "[MẪU] {$names['vi']}",
                        'slug' => self::CATEGORY_SLUG_PREFIX.Str::slug($names['vi']),
                        'description' => "<p>[MẪU] Mô tả danh mục demo — thay bằng nội dung thật.</p>",
                        'is_published' => true,
                    ],
                    'en' => [
                        'name' => "[SAMPLE] {$names['en']}",
                        'slug' => 'sample-demo-'.Str::slug($names['en']),
                        'description' => '<p>[SAMPLE] Demo category description — replace with real content.</p>',
                        'is_published' => true,
                    ],
                ]);
                $category->save();

                foreach (self::STYLES as $styleIndex => $style) {
                    $number = str_pad((string) ($styleIndex + 1), 2, '0', STR_PAD_LEFT);
                    $code = self::CODE_PREFIX."{$key}-{$number}";

                    $product = new Product([
                        'product_category_id' => $category->getKey(),
                        'code' => $code,
                        'is_featured' => $styleIndex === 0,
                        'sort_order' => ++$productSort,
                        'is_active' => true,
                        'og_image_id' => null,
                    ]);

                    $nameVi = "[MẪU] {$names['vi']} {$style['vi']} {$number}";
                    $nameEn = "[SAMPLE] {$names['en']} {$style['en']} {$number}";

                    $this->translate($product, [
                        'vi' => [
                            'name' => $nameVi,
                            'slug' => Str::slug($nameVi),
                            'short_description' => '[MẪU] Mô tả ngắn demo — thay bằng nội dung thật.',
                            'description' => $this->description('vi'),
                            'seo_title' => null,
                            'seo_description' => null,
                            'is_published' => true,
                        ],
                        'en' => [
                            'name' => $nameEn,
                            'slug' => Str::slug($nameEn),
                            'short_description' => '[SAMPLE] Demo short description — replace with real content.',
                            'description' => $this->description('en'),
                            'seo_title' => null,
                            'seo_description' => null,
                            'is_published' => true,
                        ],
                    ]);
                    $product->save();

                    $this->gallery($product, $images, $productIndex);
                    $this->attributeValues($product, $attributes);
                    $productIndex++;
                }
            }
        });

        $this->command?->info('Đã tạo '.count(self::CATEGORIES).' danh mục và '.(count(self::CATEGORIES) * count(self::STYLES)).' sản phẩm demo ([MẪU] / [SAMPLE]).');
    }

    /**
     * Dùng thuộc tính có sẵn (Kích thước, Chất liệu, Độ dày…); chưa có thì tạo bản [MẪU].
     *
     * @return list<Attribute>
     */
    private function demoAttributes(): array
    {
        $wanted = [
            ['vi' => 'Kích thước', 'en' => 'Size'],
            ['vi' => 'Chất liệu', 'en' => 'Material'],
            ['vi' => 'Độ dày', 'en' => 'Thickness'],
        ];

        $result = [];

        foreach ($wanted as $names) {
            $attribute = Attribute::whereTranslation('name', $names['vi'], 'vi')->first()
                ?? Attribute::whereTranslation('name', "[MẪU] {$names['vi']}", 'vi')->first();

            if (! $attribute) {
                $attribute = new Attribute(['sort_order' => (int) Attribute::max('sort_order') + 1]);
                $this->translate($attribute, [
                    'vi' => ['name' => "[MẪU] {$names['vi']}"],
                    'en' => ['name' => "[SAMPLE] {$names['en']}"],
                ]);
                $attribute->save();
            }

            $result[] = $attribute;
        }

        return $result;
    }

    /**
     * 3 ảnh / sản phẩm, xoay vòng trong thư viện; ảnh đầu là ảnh đại diện.
     *
     * @param  list<int>  $images
     */
    private function gallery(Product $product, array $images, int $productIndex): void
    {
        $count = min(3, count($images));

        for ($i = 0; $i < $count; $i++) {
            ProductImage::create([
                'product_id' => $product->getKey(),
                'media_id' => $images[($productIndex + $i) % count($images)],
                'is_cover' => $i === 0,
                'sort_order' => $i + 1,
            ]);
        }
    }

    /**
     * Giá trị là chỗ trống ghi rõ [MẪU], KHÔNG phải thông số thật.
     *
     * @param  list<Attribute>  $attributes
     */
    private function attributeValues(Product $product, array $attributes): void
    {
        foreach ($attributes as $index => $attribute) {
            $value = new ProductAttributeValue([
                'product_id' => $product->getKey(),
                'attribute_id' => $attribute->getKey(),
                'sort_order' => $index + 1,
            ]);
            $this->translate($value, [
                'vi' => ['value' => '[MẪU] cần nhập giá trị thật'],
                'en' => ['value' => '[SAMPLE] real value needed'],
            ]);
            $value->save();
        }
    }

    private function description(string $locale): string
    {
        return $locale === 'vi'
            ? '<h2>[MẪU] Giới thiệu sản phẩm</h2><p>[MẪU] Đoạn mô tả demo để xem bố cục trang — thay bằng nội dung thật.</p>'
                .'<h3>[MẪU] Ứng dụng</h3><ul><li>[MẪU] Ứng dụng 1</li><li>[MẪU] Ứng dụng 2</li></ul>'
            : '<h2>[SAMPLE] Product overview</h2><p>[SAMPLE] Demo paragraph to preview the layout — replace with real content.</p>'
                .'<h3>[SAMPLE] Applications</h3><ul><li>[SAMPLE] Application 1</li><li>[SAMPLE] Application 2</li></ul>';
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function translate(object $model, array $translations): void
    {
        foreach ($translations as $locale => $values) {
            $model->translateOrNew($locale)->fill($values);
        }
    }
}
