<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\Concerns\LoadsFaqs;
use App\Models\Document;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\HtmlSanitizer;
use App\Support\PublicUrl;
use App\Support\Seo;
use App\Support\SiteCards;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Trang sản phẩm: tất cả sản phẩm, danh mục, chi tiết. Đường dẫn theo config/public_urls.php.
 */
class ProductController extends Controller
{
    use LoadsFaqs;

    private const PER_PAGE = 12;

    private const SORTS = ['default', 'newest', 'name'];

    public function index(Request $request): View
    {
        $locale = app()->getLocale();

        return view('site.products.index', [
            'title' => __('site.products.all'),
            'heading' => __('site.products.all'),
            'description' => null,
            'category' => null,
            'breadcrumbs' => [['label' => __('site.products.all')]],
            'products' => $this->paginate(SiteCards::products($locale), $request, $locale),
            'sidebar' => $this->categoryTree($locale, null),
            'sort' => $this->sort($request),
            // Mô tả trang: tên các danh mục đang hiển thị (dữ liệu thật trong admin).
            'metaDescription' => Str::limit(config('app.name').' — '.collect($this->categoryTree($locale, null))->pluck('name')->implode(', '), 160),
            'alternates' => PublicUrl::alternates(['products_index']),
            'seo' => ['hreflang' => Seo::pair('products_index')],
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        $locale = app()->getLocale();
        $category = $this->findBySlug(ProductCategory::query(), $slug, $locale);
        $t = $category->translate($locale);

        $query = SiteCards::products($locale)->whereIn('product_category_id', [$category->id, ...$category->descendantIds()]);

        $breadcrumbs = [['label' => __('site.products.all'), 'url' => PublicUrl::path('products_index', $locale)]];
        foreach ($this->ancestors($category) as $parent) {
            if ($url = PublicUrl::visible($parent, $locale)) {
                $breadcrumbs[] = ['label' => $parent->translate($locale)->name, 'url' => $url];
            }
        }
        $breadcrumbs[] = ['label' => $t->name];

        return view('site.products.index', [
            'title' => $t->seo_title ?: $t->name,
            'metaDescription' => $t->seo_description ?: Str::limit(trim(strip_tags((string) $t->description)), 160),
            'heading' => $t->name,
            'description' => HtmlSanitizer::clean($t->description),
            'category' => $category,
            'breadcrumbs' => $breadcrumbs,
            'products' => $this->paginate($query, $request, $locale),
            'sidebar' => $this->categoryTree($locale, $category),
            'sort' => $this->sort($request),
            'faqs' => $this->faqs($category, $locale),
            'alternates' => PublicUrl::alternates([$category, $category->parent, 'products_index']),
            'seo' => ['hreflang' => Seo::pair($category), 'image' => Seo::image($t->og_image_id, $category->image_id)],
        ]);
    }

    public function show(string $slug): View
    {
        $locale = app()->getLocale();
        $product = $this->findBySlug(Product::query(), $slug, $locale);
        $product->load(['images.media', 'images.translations', 'attributeValues.attribute.translations', 'attributeValues.translations', 'category.translations']);
        $t = $product->translate($locale);
        $category = $product->category;
        $categoryUrl = $category ? PublicUrl::visible($category, $locale) : null;

        $breadcrumbs = [['label' => __('site.products.all'), 'url' => PublicUrl::path('products_index', $locale)]];
        if ($categoryUrl) {
            foreach ($this->ancestors($category) as $parent) {
                if ($url = PublicUrl::visible($parent, $locale)) {
                    $breadcrumbs[] = ['label' => $parent->translate($locale)->name, 'url' => $url];
                }
            }
            $breadcrumbs[] = ['label' => $category->translate($locale)->name, 'url' => $categoryUrl];
        }
        $breadcrumbs[] = ['label' => $t->name];

        // Ảnh đại diện lên đầu gallery.
        $images = $product->images
            ->filter(fn ($image) => $image->media?->isImage())
            ->sortByDesc('is_cover')
            ->values()
            ->map(fn ($image) => [
                'large' => $image->media->url('large'),
                'thumb' => $image->media->url('thumb'),
                'alt' => $image->altFor($locale) ?: $t->name,
            ]);

        $specs = $product->attributeValues->map(fn ($v) => [
            'name' => $v->attribute?->translate($locale, false)?->name ?? $v->attribute?->translate('vi', false)?->name,
            'value' => $v->valueFor($locale),
        ])->filter(fn ($s) => filled($s['name']) && filled($s['value']))->values();

        $documents = Document::query()
            ->active()
            ->where('product_id', $product->id)
            ->where('locale', $locale)
            ->with('media')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Document $d) => $d->hasFile());

        $related = SiteCards::products($locale)
            ->whereKeyNot($product->id)
            ->where('product_category_id', $product->product_category_id)
            ->with(SiteCards::PRODUCT_WITH)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => SiteCards::product($p, $locale));

        return view('site.products.show', [
            'product' => $product,
            'title' => $t->seo_title ?: $t->name,
            'metaDescription' => $t->seo_description ?: Str::limit(trim(strip_tags((string) ($t->short_description ?: $t->description))), 160),
            'name' => $t->name,
            'shortDescription' => $t->short_description,
            'description' => HtmlSanitizer::clean($t->description),
            'category' => $categoryUrl ? ['name' => $category->translate($locale)->name, 'url' => $categoryUrl] : null,
            'images' => $images,
            'specs' => $specs,
            'documents' => $documents,
            'faqs' => $this->faqs($product, $locale),
            'related' => $related,
            'breadcrumbs' => $breadcrumbs,
            'alternates' => PublicUrl::alternates([$product, $category, 'products_index']),
            'seo' => [
                'hreflang' => Seo::pair($product),
                'image' => Seo::image($product->og_image_id, $images->first()['large'] ?? null),
                'type' => 'product',
                'schema' => [Seo::product([
                    'name' => $t->name,
                    'code' => $product->code,
                    'images' => $images->pluck('large')->take(5)->all(),
                    'description' => $t->short_description ?: $t->description,
                    'category' => $categoryUrl ? $category->translate($locale)->name : null,
                    'specs' => $specs->all(),
                ])],
            ],
        ]);
    }

    /** Tìm theo slug của ngôn ngữ đang xem; không hiển thị được (tắt, nháp, đã xóa) → 404. */
    private function findBySlug(Builder $query, string $slug, string $locale): ProductCategory|Product
    {
        $model = $query
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('slug', $slug))
            ->with('translations')
            ->first();

        abort_unless($model && PublicUrl::visible($model, $locale), 404);

        return $model;
    }

    private function sort(Request $request): string
    {
        $sort = (string) $request->query('sort', 'default');

        return in_array($sort, self::SORTS, true) ? $sort : 'default';
    }

    private function paginate(Builder $query, Request $request, string $locale)
    {
        match ($this->sort($request)) {
            'newest' => $query->latest('id'),
            'name' => $query->orderByTranslation('name'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        return $query
            ->with(SiteCards::PRODUCT_WITH)
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Product $p) => SiteCards::product($p, $locale));
    }

    /** Danh mục cha → con (ẩn danh mục không hiển thị được ở ngôn ngữ này), đánh dấu mục đang xem. */
    private function categoryTree(string $locale, ?ProductCategory $current): array
    {
        $all = ProductCategory::query()
            ->where('is_active', true)
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true))
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $activeIds = $current ? [$current->id, ...$this->ancestors($current)->pluck('id')->all()] : [];

        $build = function (?int $parentId) use (&$build, $all, $locale, $current, $activeIds): array {
            return $all->where('parent_id', $parentId)->map(fn (ProductCategory $c) => [
                'name' => $c->translate($locale)->name,
                'url' => PublicUrl::forModel($c, $locale),
                'current' => $current?->id === $c->id,
                'open' => in_array($c->id, $activeIds, true),
                'children' => $build($c->id),
            ])->values()->all();
        };

        return $build(null);
    }

    /** Các danh mục cha, từ gốc xuống. */
    private function ancestors(ProductCategory $category)
    {
        $chain = collect();
        $parent = $category->parent;

        while ($parent && $chain->count() < 10) {
            $chain->prepend($parent);
            $parent = $parent->parent;
        }

        return $chain;
    }
}
