<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\NewsCategory;
use App\Models\Post;
use App\Models\Product;
use App\Support\HtmlSanitizer;
use App\Support\PublicUrl;
use App\Support\Seo;
use App\Support\SiteCards;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Tin tức: tất cả bài, chuyên mục, chi tiết bài.
 */
class NewsController extends Controller
{
    private const PER_PAGE = 8;

    public function index(): View
    {
        $locale = app()->getLocale();

        return view('site.news.index', [
            'title' => __('site.news.all'),
            'heading' => __('site.news.all'),
            'description' => null,
            'breadcrumbs' => [['label' => __('site.news.all')]],
            'posts' => $this->paginate(SiteCards::posts($locale), $locale),
            'sidebar' => $this->sidebar($locale, null),
            'alternates' => PublicUrl::alternates(['news_index']),
            'seo' => ['hreflang' => Seo::pair('news_index')],
        ]);
    }

    public function category(string $slug): View
    {
        $locale = app()->getLocale();
        $category = $this->findBySlug(NewsCategory::query(), $slug, $locale);
        $t = $category->translate($locale);

        $breadcrumbs = [['label' => __('site.news.all'), 'url' => PublicUrl::path('news_index', $locale)]];
        if ($category->parent && ($url = PublicUrl::visible($category->parent, $locale))) {
            $breadcrumbs[] = ['label' => $category->parent->translate($locale)->name, 'url' => $url];
        }
        $breadcrumbs[] = ['label' => $t->name];

        return view('site.news.index', [
            'title' => $t->seo_title ?: $t->name,
            'metaDescription' => $t->seo_description ?: Str::limit(trim(strip_tags((string) $t->description)), 160),
            'heading' => $t->name,
            'description' => $t->description,
            'breadcrumbs' => $breadcrumbs,
            'posts' => $this->paginate(SiteCards::posts($locale)->whereIn('news_category_id', [$category->id, ...$category->descendantIds()]), $locale),
            'sidebar' => $this->sidebar($locale, $category),
            'alternates' => PublicUrl::alternates([$category, $category->parent, 'news_index']),
            'seo' => ['hreflang' => Seo::pair($category), 'image' => Seo::image($category->og_image_id)],
        ]);
    }

    public function show(string $slug): View
    {
        $locale = app()->getLocale();
        $post = $this->findBySlug(Post::query(), $slug, $locale);
        $post->load(['coverImage.translations', 'category.translations', 'category.parent.translations']);
        $t = $post->translate($locale);
        $category = $post->category;
        $categoryUrl = $category ? PublicUrl::visible($category, $locale) : null;

        $breadcrumbs = [['label' => __('site.news.all'), 'url' => PublicUrl::path('news_index', $locale)]];
        if ($categoryUrl) {
            $breadcrumbs[] = ['label' => $category->translate($locale)->name, 'url' => $categoryUrl];
        }
        $breadcrumbs[] = ['label' => $t->title];

        $products = SiteCards::products($locale)
            ->whereIn('id', $post->products()->pluck('products.id'))
            ->with(SiteCards::PRODUCT_WITH)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Product $p) => SiteCards::product($p, $locale));

        $related = SiteCards::posts($locale)
            ->whereKeyNot($post->id)
            ->when($category, fn (Builder $q) => $q->where('news_category_id', $category->id))
            ->with(SiteCards::POST_WITH)
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Post $p) => SiteCards::post($p, $locale));

        return view('site.news.show', [
            'post' => SiteCards::post($post, $locale),
            'title' => $t->seo_title ?: $t->title,
            'metaDescription' => $t->seo_description ?: Str::limit(trim(strip_tags((string) ($t->excerpt ?: $t->content))), 160),
            'lead' => $t->excerpt,
            'content' => HtmlSanitizer::clean($t->content),
            'products' => $products,
            'related' => $related,
            'breadcrumbs' => $breadcrumbs,
            'sidebar' => $this->sidebar($locale, $category),
            'alternates' => PublicUrl::alternates([$post, $category, 'news_index']),
            'seo' => [
                'hreflang' => Seo::pair($post),
                'image' => $image = Seo::image($post->og_image_id, $post->coverImage),
                'type' => 'article',
                'schema' => [Seo::article([
                    'title' => $t->title,
                    'description' => $t->excerpt ?: $t->content,
                    'image' => $image,
                    'published' => $post->published_at,
                    'modified' => max($post->updated_at, $t->updated_at),
                    'locale' => $locale,
                ])],
            ],
        ]);
    }

    private function findBySlug(Builder $query, string $slug, string $locale): NewsCategory|Post
    {
        $model = $query
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('slug', $slug))
            ->with('translations')
            ->first();

        abort_unless($model && PublicUrl::visible($model, $locale), 404);

        return $model;
    }

    private function paginate(Builder $query, string $locale)
    {
        return $query
            ->with(SiteCards::POST_WITH)
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Post $p) => SiteCards::post($p, $locale));
    }

    /** Sidebar: cây chuyên mục + bài mới nhất. */
    private function sidebar(string $locale, ?NewsCategory $current): array
    {
        $all = NewsCategory::query()
            ->where('is_active', true)
            ->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale)->where('is_published', true))
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $build = function (?int $parentId) use (&$build, $all, $locale, $current): array {
            return $all->where('parent_id', $parentId)->map(fn (NewsCategory $c) => [
                'name' => $c->translate($locale)->name,
                'url' => PublicUrl::forModel($c, $locale),
                'current' => $current?->id === $c->id,
                'open' => $current && ($current->id === $c->id || $current->parent_id === $c->id),
                'children' => $build($c->id),
            ])->values()->all();
        };

        return [
            'categories' => $build(null),
            'latest' => SiteCards::posts($locale)
                ->with(SiteCards::POST_WITH)
                ->latest('published_at')
                ->limit(4)
                ->get()
                ->map(fn (Post $p) => SiteCards::post($p, $locale)),
        ];
    }
}
