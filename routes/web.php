<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LanguageController;
use Illuminate\Support\Facades\Route;

// "/" → /vi hoặc /en (tạm thời theo cookie; tự nhận diện quốc gia làm ở P8). Không cache trang này.
Route::get('/', [LanguageController::class, 'root'])->name('root');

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
    });
