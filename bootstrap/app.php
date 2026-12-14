<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Module 14: redirect 301/302 (chạy trước định tuyến để bắt cả URL không còn route).
        $middleware->append(\App\Http\Middleware\HandleRedirects::class);
        // P8: cache toàn trang public (sau redirect, trước session / định tuyến). Quy tắc: App\Support\PageCache.
        $middleware->append(\App\Http\Middleware\CachePublicPage::class);
        // URL có "/" cuối → 301 sang bản không có "/".
        $middleware->prepend(\App\Http\Middleware\RedirectTrailingSlash::class);
        $middleware->alias(['locale' => \App\Http\Middleware\SetLocale::class]);
        // Cookie chọn ngôn ngữ không cần mã hóa (chỉ là vi/en).
        $middleware->encryptCookies(except: ['site_locale']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
