<?php

namespace App\Http\Controllers\Site;

use App\Enums\HomeBlockType;
use App\Http\Controllers\Controller;
use App\Models\HomeBlock;
use App\Models\Media;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Trang chủ — bố cục theo trang tham khảo của chủ dự án; mọi nội dung lấy từ admin.
 * Khu nào không có dữ liệu (đã xuất bản / đang bật) thì view tự ẩn.
 */
class HomeController extends Controller
{
    private string $locale;

    public function __invoke(): View
    {
        $this->locale = app()->getLocale();

        $categories = $this->categories();
        [$projectsTitle, $projects] = $this->projects();

        return view('site.home', [
            'hero' => [
                'title' => Setting::get('hero_title', $this->locale),
                'subtitle' => Setting::get('hero_subtitle', $this->locale),
                'image' => $this->mediaUrl(Setting::get('hero_image_id'), 'large'),
            ],
            'slides' => $this->slides(),
            'steps' => $this->blocks(HomeBlockType::Step),
            'categories' => $categories,
            'showcase' => $this->showcase($categories),
            'projectsTitle' => $projectsTitle,
            'projects' => $projects,
            'partners' => $this->blocks(HomeBlockType::Partner),
            'testimonials' => $this->blocks(HomeBlockType::Testimonial),
            'features' => $this->blocks(HomeBlockType::Feature),
            'slogan' => [
                'title' => Setting::get('slogan_title', $this->locale),
                'subtitle' => Setting::get('slogan_subtitle', $this->locale),
            ],
            'quote' => [
                'title' => Setting::get('quote_title', $this->locale),
                'text' => Setting::get('quote_text', $this->locale),
                'image' => $this->mediaUrl(Setting::get('quote_image_id'), 'large'),
                'contact_url' => $this->contactUrl(),
            ],
        ]);
    }

    private function published(): \Closure
    {
        return fn (Builder $q) => $q->where('locale', $this->locale)->where('is_published', true);
    }

    private function mediaUrl(mixed $id, string $variant): ?string
    {
        $media = $id ? Media::query()->find($id) : null;

        return $media?->isImage() ? $media->url($variant) : null;
    }

    /** @return Collection<int, array> */
    private function blocks(HomeBlockType $type): Collection
    {
        return HomeBlock::forHome($type, $this->locale)->map(function (HomeBlock $block) {
            $t = $block->translate($this->locale, false) ?? $block->translate('vi', false);

            return [
                'title' => $t?->title,
                'subtitle' => $t?->subtitle,
                'content' => $t?->content,
                'image' => $block->media?->isImage() ? $block->media->url($block->type === HomeBlockType::Partner ? 'medium' : 'medium') : null,
                'icon' => $block->icon,
                'url' => $block->link_url,
            ];
        });
    }

    /** Slide banner đầu trang (ảnh cỡ lớn); link trống = trang Sản phẩm của ngôn ngữ đang xem. */
    private function slides(): Collection
    {
        return HomeBlock::forHome(HomeBlockType::Slide, $this->locale)
            ->filter(fn (HomeBlock $block) => $block->media?->isImage())
            ->map(function (HomeBlock $block) {
                $t = $block->translate($this->locale, false);

                return [
                    'eyebrow' => $t?->subtitle,
                    'title' => $t?->title,
                    'content' => $t?->content,
                    'image' => $block->media->url('large'),
                    'alt' => $block->media->translate($this->locale, false)?->alt ?: $t?->title,
                    'url' => $block->link_url ?: PublicUrl::path('products_index', $this->locale),
                ];
            })
            ->values();
    }

    /** Danh mục cấp 1 (băng chuyền nền tối): ảnh = ảnh đại diện sản phẩm đầu tiên. */
    private function categories(): Collection
    {
        $categories = ProductCategory::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->whereHas('translations', $this->published())
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $covers = Product::query()
            ->whereIn('product_category_id', $categories->modelKeys())
            ->where('is_active', true)
            ->whereHas('coverImage')
            ->with('coverImage.media')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('product_category_id')
            ->keyBy('product_category_id');

        return $categories->map(fn (ProductCategory $c) => [
            'id' => $c->id,
            'model' => $c,
            'name' => $c->translate($this->locale)->name,
            'description' => Str::limit(trim(strip_tags((string) $c->translate($this->locale)->description)), 140),
            'url' => PublicUrl::forModel($c, $this->locale),
            'image' => $covers->get($c->id)?->coverImage?->media?->url('medium'),
        ]);
    }

    /**
     * Sản phẩm tiêu biểu có tab theo danh mục: ['all' => [...], <id danh mục> => [...]].
     *
     * @return array<string, array{label: string, products: Collection}>
     */
    private function showcase(Collection $categories): array
    {
        $query = fn () => Product::query()
            ->where('is_active', true)
            ->whereHas('translations', $this->published())
            ->whereHas('category', fn (Builder $q) => $q->whereNull('deleted_at'))
            ->with(['translations', 'coverImage.media', 'coverImage.translations', 'attributeValues.attribute.translations', 'attributeValues.translations'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('id')
            ->limit(6);

        $tabs = ['all' => ['label' => __('site.all'), 'products' => $query()->get()->map(fn ($p) => $this->productCard($p))]];

        foreach ($categories as $category) {
            $ids = [$category['id'], ...$category['model']->descendantIds()];
            $products = $query()->whereIn('product_category_id', $ids)->get();

            if ($products->isNotEmpty()) {
                $tabs[(string) $category['id']] = ['label' => $category['name'], 'products' => $products->map(fn ($p) => $this->productCard($p))];
            }
        }

        return $tabs['all']['products']->isEmpty() ? [] : $tabs;
    }

    private function productCard(Product $product): array
    {
        $t = $product->translate($this->locale);

        return [
            'name' => $t->name,
            'code' => $product->code,
            'url' => PublicUrl::forModel($product, $this->locale),
            'image' => $product->coverImage?->media?->url('medium'),
            'alt' => $product->coverImage?->altFor($this->locale) ?: $t->name,
            // 2 thuộc tính đầu (vd. Kích thước / Độ dày), giống dòng "Diện tích / Chi phí" của bản tham khảo.
            'specs' => $product->attributeValues->take(2)->map(fn ($v) => [
                'name' => $v->attribute?->translate($this->locale, false)?->name ?? $v->attribute?->translate('vi', false)?->name,
                'value' => $v->valueFor($this->locale),
            ])->filter(fn ($s) => filled($s['name']) && filled($s['value']))->values()->all(),
        ];
    }

    /** Băng chuyền "Công trình": bài trong chuyên mục Công trình (slug vi "cong-trinh"); chưa có thì lấy tin mới. */
    private function projects(): array
    {
        $postQuery = fn () => Post::query()
            ->whereHas('translations', $this->published())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['translations', 'coverImage.translations'])
            ->latest('published_at')
            ->limit(8);

        $category = NewsCategory::query()
            ->where('is_active', true)
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', 'vi')->where('slug', 'cong-trinh'))
            ->first();

        $posts = $category ? $postQuery()->whereIn('news_category_id', [$category->id, ...$category->descendantIds()])->get() : collect();
        $title = __('site.home.projects');

        if ($posts->isEmpty()) {
            $posts = $postQuery()->get();
            $title = __('site.home.news');
        }

        return [$title, $posts->map(function (Post $post) {
            $t = $post->translate($this->locale);

            return [
                'title' => $t->title,
                'excerpt' => $t->excerpt,
                'date' => $post->published_at,
                'url' => PublicUrl::forModel($post, $this->locale),
                'image' => $post->coverImage?->url('medium'),
                'alt' => $post->coverImage?->translate($this->locale, false)?->alt ?: $t->title,
            ];
        })];
    }

    /** Nút "Đăng ký nhận báo giá": trang Liên hệ nếu đã xuất bản (P5 đổi thành popup form). */
    private function contactUrl(): string
    {
        $contact = Page::system('contact');

        return ($contact && $contact->translate($this->locale, false)?->is_published)
            ? PublicUrl::forModel($contact, $this->locale)
            : '#lien-he';
    }
}
