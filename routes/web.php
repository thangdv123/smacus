<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Module 11 — tải tài liệu (đếm lượt tải). Đường dẫn sẽ chốt lại khi làm giao diện public.
Route::get('/tai-xuong/{document}', \App\Http\Controllers\DocumentDownloadController::class)
    ->whereNumber('document')
    ->middleware('throttle:30,1')
    ->name('documents.download');
