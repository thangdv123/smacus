<?php

/*
| Cấu hình giao diện public (P8).
*/

return [
    // Giả lập quốc gia khi test trang "/" (local không có Cloudflare). Vd: VN, US. Bỏ qua ở production.
    'geo_fake_country' => env('GEO_FAKE_COUNTRY'),

    // Cache toàn trang public (/vi…, /en…): lưu HTML vào file, tự xóa khi sửa nội dung trong admin.
    // Mặc định chỉ bật ở production (local sửa code/giao diện thấy ngay). Bật thử ở local: PAGE_CACHE=true.
    'page_cache' => [
        'enabled' => filled(env('PAGE_CACHE')) ? (bool) env('PAGE_CACHE') : env('APP_ENV') === 'production',
        'ttl' => (int) env('PAGE_CACHE_TTL', 43200), // giây (12 giờ)
    ],
];
