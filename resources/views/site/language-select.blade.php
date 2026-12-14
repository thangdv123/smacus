{{--
    Trang "/" cho bot (Google, AI…): không tự chuyển hướng theo vị trí, chỉ đưa liên kết hai ngôn ngữ.
    Khách thật được chuyển thẳng sang /vi hoặc /en (LanguageController::root).
--}}
@php
    $brand = config('app.name');
    $logo = ($id = \App\Models\Setting::get('logo_id')) ? \App\Models\Media::query()->find($id)?->url() : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand }} — Tiếng Việt / English</title>
    <meta name="robots" content="noindex, follow">
    <link rel="alternate" hreflang="vi-VN" href="{{ \App\Support\Seo::absolute('/vi') }}">
    <link rel="alternate" hreflang="en-US" href="{{ \App\Support\Seo::absolute('/en') }}">
    <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Seo::absolute('/en') }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; background: #eef2f8; color: #10264a; }
        main { text-align: center; padding: 2rem; }
        img { max-width: 160px; height: auto; }
        nav { display: flex; gap: 1rem; justify-content: center; margin-top: 1.5rem; }
        a { display: inline-block; padding: .75rem 1.5rem; background: #193c6a; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        @if ($logo)<img src="{{ $logo }}" alt="{{ $brand }}" width="160">@else<h1>{{ $brand }}</h1>@endif
        <nav>
            <a href="/vi" hreflang="vi" lang="vi">Tiếng Việt</a>
            <a href="/en" hreflang="en" lang="en">English</a>
        </nav>
    </main>
</body>
</html>
