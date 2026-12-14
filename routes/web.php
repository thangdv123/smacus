<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LanguageController;
use App\Http\Controllers\Site\LeadFormController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProductController;
use App\Http\Controllers\Site\QuoteController;
use App\Http\Controllers\Site\SeoController;
use App\Support\LeadForms;
use Illuminate\Support\Facades\Route;

// "/" → /vi hoặc /en (tạm thời theo cookie; tự nhận diện quốc gia làm ở P8). Không cache trang này.
Route::get('/', [LanguageController::class, 'root'])->name('root');

// SEO (P7): sitemap index + từng ngôn ngữ, robots.txt, llms.txt (sinh động theo dữ liệu và APP_URL).
Route::get('/sitemap.xml', [SeoController::class, 'sitemapIndex'])->name('sitemap');
Route::get('/sitemap-{locale}.xml', [SeoController::class, 'sitemap'])->whereIn('locale', ['vi', 'en'])->name('sitemap.locale');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

// P8: mã CSRF mới cho form trong trang đã cache (JS gọi ngay trước khi gửi form). Không cache.
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store, private'))
    ->middleware('throttle:60,1')
    ->name('csrf.token');

// Nút chọn ngôn ngữ trên thanh trên cùng.
Route::get('/ngon-ngu/{locale}', [LanguageController::class, 'switch'])
    ->whereIn('locale', ['vi', 'en'])
    ->name('language.switch');

// Module 11 — tải tài liệu (đếm lượt tải). Đường dẫn sẽ chốt lại khi làm giao diện public.
Route::get('/tai-xuong/{document}', DocumentDownloadController::class)
    ->whereNumber('document')
    ->middleware('throttle:30,1')
    ->name('documents.download');

// Giao diện public song ngữ. Đường dẫn các trang khớp config/public_urls.php.
Route::prefix('{locale}')
    ->whereIn('locale', ['vi', 'en'])
    ->middleware('locale')
    ->group(function () {
        Route::get('/', HomeController::class)->name('home');

        // Form yêu cầu báo giá: gửi (POST, giới hạn tần suất 'quote') + trang cảm ơn.
        foreach (['vi', 'en'] as $locale) {
            Route::post(substr(config("public_urls.quote_submit.{$locale}"), 4), [QuoteController::class, 'store'])
                ->where('locale', $locale)
                ->middleware('throttle:quote')
                ->name("quote.store.{$locale}");
            Route::get(substr(config("public_urls.quote_thanks.{$locale}"), 4), [QuoteController::class, 'thanks'])
                ->where('locale', $locale)
                ->name("quote.thanks.{$locale}");

            // Các form khác (đại lý, RFQ, xin mẫu, OEM): chung giới hạn tần suất với form báo giá.
            Route::post(str_replace('{slug}', '{form}', substr(config("public_urls.lead_submit.{$locale}"), 4)), [LeadFormController::class, 'store'])
                ->where('locale', $locale)
                ->whereIn('form', array_keys(LeadForms::FORMS))
                ->middleware('throttle:quote')
                ->name("lead.store.{$locale}");
            Route::get(str_replace('{slug}', '{form}', substr(config("public_urls.lead_thanks.{$locale}"), 4)), [LeadFormController::class, 'thanks'])
                ->where('locale', $locale)
                ->whereIn('form', array_keys(LeadForms::FORMS))
                ->name("lead.thanks.{$locale}");
        }

        // Đường dẫn từng ngôn ngữ lấy từ config/public_urls.php (cùng mẫu với redirect tự động).
        // Trang tĩnh /{locale}/{slug} đăng ký cuối cùng để không đè các đường dẫn khác.
        $pages = [
            'products_index' => [ProductController::class, 'index'],
            'product_category' => [ProductController::class, 'category'],
            'product' => [ProductController::class, 'show'],
            'news_index' => [NewsController::class, 'index'],
            'news_category' => [NewsController::class, 'category'],
            'post' => [NewsController::class, 'show'],
            'page' => [PageController::class, 'show'],
        ];

        foreach ($pages as $type => $action) {
            // Gom theo đường dẫn: giống nhau ở hai ngôn ngữ (vd. /{slug}) thì chỉ 1 route.
            $byUri = [];
            foreach (config("public_urls.{$type}") as $locale => $pattern) {
                $byUri[substr($pattern, strlen("/{$locale}/"))][] = $locale;
            }

            foreach ($byUri as $uri => $locales) {
                Route::get($uri, $action)
                    ->whereIn('locale', $locales)
                    ->where('slug', '[A-Za-z0-9_\-]+')
                    ->name($type.'.'.implode('-', $locales));
            }
        }
    });
