<?php

/*
|--------------------------------------------------------------------------
| Mẫu đường dẫn public (Module 14)
|--------------------------------------------------------------------------
|
| Dùng để tự tạo redirect 301 khi đổi slug. Giao diện public (làm sau) cũng
| phải đọc đường dẫn từ đây để hai bên luôn khớp. {slug} = slug theo ngôn ngữ.
| Muốn đổi cấu trúc URL thì đổi TRƯỚC khi website chạy thật; redirect đã tạo
| tự động lưu URL đầy đủ nên không tự đổi theo.
|
*/

return [
    // Trang không có slug (dùng cho menu).
    'home' => [
        'vi' => '/vi',
        'en' => '/en',
    ],
    'products_index' => [
        'vi' => '/vi/san-pham',
        'en' => '/en/products',
    ],
    'news_index' => [
        'vi' => '/vi/tin-tuc',
        'en' => '/en/news',
    ],

    // Form yêu cầu báo giá (P5): địa chỉ gửi (POST) và trang cảm ơn.
    'quote_submit' => [
        'vi' => '/vi/bao-gia',
        'en' => '/en/quote',
    ],
    'quote_thanks' => [
        'vi' => '/vi/bao-gia/cam-on',
        'en' => '/en/quote/thank-you',
    ],

    // Các form khác (P6): {slug} = tên form trong App\Support\LeadForms (dealer, export-rfq, sample, oem).
    'lead_submit' => [
        'vi' => '/vi/gui-yeu-cau/{slug}',
        'en' => '/en/request/{slug}',
    ],
    'lead_thanks' => [
        'vi' => '/vi/cam-on/{slug}',
        'en' => '/en/thank-you/{slug}',
    ],

    'product_category' => [
        'vi' => '/vi/danh-muc/{slug}',
        'en' => '/en/categories/{slug}',
    ],
    'product' => [
        'vi' => '/vi/san-pham/{slug}',
        'en' => '/en/products/{slug}',
    ],
    'news_category' => [
        'vi' => '/vi/tin-tuc/chuyen-muc/{slug}',
        'en' => '/en/news/category/{slug}',
    ],
    'post' => [
        'vi' => '/vi/tin-tuc/{slug}',
        'en' => '/en/news/{slug}',
    ],
    'page' => [
        'vi' => '/vi/{slug}',
        'en' => '/en/{slug}',
    ],
];
