# Website tấm nhựa nội thất — quy tắc dự án

> File này dành cho Claude Code. Đọc kỹ trước mọi thao tác. Trả lời chủ dự án bằng tiếng Việt.

## 1. Bối cảnh

- Website nhà máy B2B, KHÔNG phải shop bán lẻ, không giỏ hàng giai đoạn đầu.
- Tiếng Việt: lấy lead đại lý / thợ thi công / công trình trong nước.
- Tiếng Anh: lấy RFQ từ nhà nhập khẩu, nhà phân phối, khách OEM/private label tại Mỹ.
- Ra mắt **cả hai ngôn ngữ cùng lúc**.
- Thương hiệu: **Smacus** (đã chốt). Lấy từ `APP_NAME` (`config('app.name')`) / settings, không hard-code trong code. Domain: **smacus.vn** (chốt 14/12/2026) — code lấy từ `.env` `APP_URL` (local giữ `http://127.0.0.1:8000`, production đặt `https://smacus.vn`), không hard-code.
- KHÔNG tự bịa: tên thương hiệu, thông số sản phẩm, giá, chứng nhận, công suất, MOQ, mã HS, thuế xuất khẩu. Dữ liệu mẫu (seeder) phải ghi rõ tiền tố `[MẪU]` / `[SAMPLE]`. Thiếu dữ liệu thật thì hỏi chủ dự án.
- Chủ dự án tự code cùng AI: làm từng bước nhỏ, giải thích ngắn gọn, sau mỗi bước báo cách kiểm tra và đề nghị commit Git.

## 2. Công nghệ đã chốt

- **Laravel 13**, **Filament 5** (Livewire 4), Blade + Tailwind CSS + Vite (render phía server, không SPA).
- PHP: máy local chạy **PHP 8.4**, nhưng code phải **tương thích PHP 8.3** (hosting chưa chốt).
- Database: MySQL/MariaDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Không dùng SQLite (Laravel 13 mặc định SQLite → phải đổi `.env` sang `DB_CONNECTION=mysql`).
- Cache / queue / session: driver `database`. Thiết kế để sau nâng Redis được.
- Bản dịch nội dung: package `astrotomic/laravel-translatable` (bảng `*_translations` riêng, KHÔNG lưu JSON).
- Không dùng plugin Filament bên thứ ba nếu chưa chắc hỗ trợ Filament 5; ưu tiên tự viết helper/trait dùng chung.
- Không đề xuất Herd / Docker / SQLite / Sail.

## 3. Môi trường local (Windows + XAMPP)

- XAMPP với PHP 8.4 Thread Safe. Extension cần bật trong `php.ini`: `intl`, `gd` (có WebP), `zip`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`. Kiểm tra bằng `php -m` trước khi cài.
- Dự án nằm trong `C:\xampp\htdocs\<tên-thư-mục>`. Chạy dev bằng `php artisan serve` (hoặc VirtualHost trỏ vào `public/`, bật `mod_rewrite`).
- Database tạo qua phpMyAdmin (hoặc `C:\xampp\mysql\bin\mysql.exe` nếu chủ dự án đồng ý). User mặc định XAMPP: `root`, mật khẩu trống.
- Composer và Node cài riêng trên máy. Lệnh chạy trong terminal của VS Code (PowerShell).
- Nếu thư mục hiện tại chưa có Laravel mà đã có file này: tạo dự án vào thư mục tạm rồi chuyển nội dung lên, **giữ nguyên CLAUDE.md**.
- Dùng Git local ngay từ đầu (`git init`), commit sau mỗi bước chạy được.
- Có biến `.env` `GEO_FAKE_COUNTRY` để giả lập quốc gia khi test (local không có Cloudflare).

## 4. Hosting & deploy (chưa thuê)

- Shared hosting Linux (cPanel/DirectAdmin) + Cloudflare (gói miễn phí).
- Yêu cầu hosting: PHP 8.3/8.4 + extension ở mục 3, có SSH, trỏ document root vào `public/`, cron mỗi phút, MySQL 8 / MariaDB 10.6+, SMTP.
- Queue: cron `* * * * * php artisan schedule:run`; trong scheduler chạy `queue:work --stop-when-empty`. Không dùng Supervisor.
- Deploy upload thủ công: build asset trên máy (`npm run build`), `composer install --no-dev --optimize-autoloader`, nén bỏ `node_modules`, `.env`, `storage/logs`, `tests`; trên server chạy `migrate --force`, `optimize` (tự xóa cache trang public), `filament:optimize`, `filament:assets`. `.env` production: `APP_URL=https://smacus.vn`, `APP_ENV=production` (cache trang tự bật), KHÔNG đặt `GEO_FAKE_COUNTRY`. File upload nằm ở `public/uploads` (disk `media`, không dùng `storage:link`, không có trong Git): khi deploy không được ghi đè/xóa thư mục này; sao lưu cùng database.

## 5. Song ngữ Việt–Anh

- URL theo thư mục `/vi/` và `/en/`, route group `{locale}` + middleware set locale. Không có dấu `/` cuối URL (bản có `/` → 301).
- Slug dịch riêng theo ngôn ngữ, duy nhất trong cùng ngôn ngữ, tự sinh từ tên (bỏ dấu tiếng Việt), sửa được.
- hreflang `vi-VN`, `en-US`, `x-default` (x-default = bản tiếng Anh, đã chốt); canonical riêng từng ngôn ngữ. Chỉ xuất hreflang khi cả hai bản đều đã xuất bản.
- Sitemap: `sitemap-vi.xml`, `sitemap-en.xml`, sitemap index.
- Nút chuyển ngôn ngữ giữ trang tương ứng; bản kia chưa có → về danh mục cha, không có nữa → trang chủ ngôn ngữ kia.
- Tự nhận diện ở `/` lần đầu: `CF-IPCountry` = VN → 302 `/vi`, khác → 302 `/en`; không có header thì Accept-Language. Khách tự chọn → cookie, không tự chuyển nữa. Link sâu không bao giờ tự chuyển. Không chuyển hướng bot. Trang `/` không cache toàn trang.
- Chuỗi giao diện cố định: `lang/vi`, `lang/en`. Nội dung: bảng dịch trong database.
- Mỗi bản dịch có trạng thái riêng (`is_published`). Mặc định admin cảnh báo khi xuất bản mà thiếu bản dịch còn lại.

## 6. Cấu trúc dữ liệu

Quy ước chung: bảng chính chứa dữ liệu dùng chung hai ngôn ngữ; bảng `*_translations` có `locale` (vi/en) + các trường dịch, unique (`<parent>_id`, `locale`) và unique (`locale`, `slug`) nếu có slug. Trường SEO dịch: `seo_title`, `seo_description`, `og_image_id` (FK `media`, nullOnDelete). Có `sort_order`, `is_active` khi hợp lý. Dùng soft delete cho nội dung chính.

**Thư viện media (kiểu WordPress)** — mọi ảnh/file upload đều đi qua đây, không dùng FileUpload riêng trong form.

- `media` (+ `_translations`: alt): `disk` (= `media`, gốc `public/uploads`, không cần `storage:link`), `directory` (Y/m), `filename`, `original_name`, `title`, `mime_type`, `size`, `width`, `height`, `variants` (thumb 300 / medium 768 / large 1600), `uploaded_by`, `folder_id`.
- `media_folders`: `parent_id`, `name` — thư mục ảo (chỉ phân loại trong database, file thật không di chuyển, URL không đổi). Xóa thư mục thì file và thư mục con chuyển lên thư mục cha. Ảnh jpg/png/webp/gif tự chuyển WebP (cạnh dài ≤ 2560); PDF lưu nguyên. Xử lý bằng GD: `App\Services\Media\MediaUploader`.
- Trong form dùng field `App\Filament\Forms\Components\MediaPicker` (lưu id media; `->multiple()` lưu mảng id; `->acceptDocuments()` cho phép PDF). Bấm nút mở popup thư viện dùng chung (render 1 lần ở cuối trang admin): thư mục, upload, chọn (nhiều), chuyển thư mục, sửa alt, xóa.

**Sản phẩm — 2 cấp: Danh mục → Sản phẩm** (KHÔNG có quản lý màu sắc)

- `product_categories` (+ `_translations`: name, slug, description, SEO, is_published): dòng hàng — tấm ốp nano, tấm lam sóng, tấm ốp trần, phụ kiện phào nẹp. Có `parent_id` nullable, `image_id` (ảnh đại diện, FK `media`, dùng chung VI/EN — băng chuyền danh mục trang chủ lấy theo thứ tự `image_id` → ảnh OG bản dịch → ảnh sản phẩm đầu tiên; ảnh chia sẻ trang danh mục: OG bản dịch → `image_id`), `sort_order`, `is_active`.
- `products` (+ `_translations`: name, slug, short_description, description, seo_title, seo_description, is_published): `product_category_id`, `code` (mã sản phẩm, unique), `is_featured`, `sort_order`, `is_active`, `og_image_id` (**dùng chung VI/EN**, nằm ở bảng chính, không dịch; trống thì dùng ảnh đại diện gallery). Mỗi sản phẩm có trang riêng.
- `product_images` (+ `_translations`: alt) = **gallery**: `product_id`, `media_id` (chọn từ thư viện media), `is_cover`, `sort_order`. Alt riêng theo sản phẩm; trống thì dùng alt của media.
- `attributes` (+ `_translations`: name) = **thuộc tính do admin tự quản lý** (Chất liệu / Material, Size, Độ dày, MOQ…): `sort_order`. KHÔNG có cột đơn vị — giá trị gõ tự do.
- `product_attribute_values` (+ `_translations`: value): `product_id`, `attribute_id`, `sort_order`; unique (`product_id`, `attribute_id`). Bản dịch `vi` bắt buộc, `en` tùy chọn — thiếu `en` thì hiển thị giá trị `vi`.
- KHÔNG có cột thông số cố định (độ dày, khổ, MOQ, lead time…) — tất cả là thuộc tính. Không tự đổi đơn vị.

**Nội dung**

- `news_categories` (+ `_translations`: name, slug, description, seo_title, seo_description, is_published), có `parent_id`, `sort_order`, `is_active`, `og_image_id` (dùng chung VI/EN): Tin tức/News → Kiến thức/Guides, Công trình/Projects, Ứng dụng/Applications (seeder `NewsCategorySeeder`). Danh sách admin hiển thị theo cây (con thụt lề dưới cha).
- `posts` (+ `_translations`: title, slug, excerpt, content, seo_title, seo_description, is_published): `news_category_id` (restrict: không xóa hẳn danh mục còn bài), `cover_image_id` (MediaPicker), `og_image_id` (dùng chung VI/EN, trống thì dùng ảnh bìa), `published_at`. Pivot `post_product` để liên kết nội bộ.
- `pages` (+ `_translations`: title, slug, content, seo_title, seo_description, is_published): `key` nullable unique cho trang hệ thống (about, contact, oem, export, quality, dealer, pricing, privacy — danh sách ở `Page::SYSTEM_PAGES`, tạo bằng `PageSeeder`, lấy bằng `Page::system('about')`), `og_image_id` (dùng chung VI/EN). Trang hệ thống không xóa được, không đổi key; trang tự tạo (key null) thêm/xóa tự do.
- `faqs` (+ `_translations`: question, answer (text thường), is_published): `faqable` đa hình nullable (null = FAQ chung; alias morph map: `page`, `product`, `product_category` — đăng ký ở AppServiceProvider), `sort_order`, `is_active`. Quản lý ở Nội dung → FAQ và ngay trong trang sửa sản phẩm / danh mục / trang (RelationManager `FaqsRelationManager`). Xóa hẳn mục được gắn thì FAQ của nó bị xóa theo (trait `HasFaqs`).
- `documents`: `type` (catalogue / spec_sheet), `locale` (tài liệu thuộc 1 ngôn ngữ, không dịch), `title`, `media_id` (PDF chọn từ thư viện media, nullOnDelete — thay cho file_path), `product_id` nullable, `download_count`, `sort_order`, `is_active`. Link tải công khai `route('documents.download')` = `/tai-xuong/{id}` (đếm lượt tải, tên file theo tiêu đề; đường dẫn chốt lại khi làm public).

**Menu** (thêm sau Module 15, theo yêu cầu chủ dự án)

- `menus`: `key` unique (giao diện gọi theo key), `name`. Menu hệ thống `header`, `footer` (`Menu::SYSTEM_MENUS`, tạo bằng `MenuSeeder`): không xóa, không đổi key. Admin tạo thêm menu khác được.
- `menu_items` (+ `_translations`: `label` nullable, `url` (chỉ loại tự nhập), `is_visible` riêng từng ngôn ngữ): `menu_id`, `parent_id` (tối đa `MenuItem::MAX_DEPTH` = 3 cấp), `type` (enum `App\Enums\MenuItemType`: home, products_index, product_category, product, news_index, news_category, post, page, custom), `linkable` đa hình (morph map thêm `post`, `news_category`), `open_in_new_tab`, `show_children` (tự liệt kê danh mục con), `sort_order`, `is_active`. Nhãn trống = lấy tên mục được trỏ tới. Mục trỏ tới nội dung chưa xuất bản / đang tắt / đã xóa tự ẩn ở ngôn ngữ đó; xóa mục cha thì mục con lên cấp trên.
- Giao diện public lấy menu bằng `Menu::tree('header', $locale)` → mảng `label`, `url`, `new_tab`, `type`, `children` (đã lọc). URL theo `config/public_urls.php` (có thêm `home`, `products_index`, `news_index`). Admin: Nội dung → Menu (sắp xếp bằng nút Lên/Xuống, cột Hiện VI/EN có tooltip lý do ẩn).

**Khối trang chủ** (thêm khi làm trang chủ public)

- `home_blocks` (+ `_translations`: title bắt buộc, subtitle, content): `type` (enum `App\Enums\HomeBlockType`: slide / step / feature / testimonial / partner), `media_id` (nullOnDelete), `icon` (danh sách `HomeBlockType::icons()`), `link_url`, `sort_order`, `is_active`. Lấy bằng `HomeBlock::forHome($type, $locale)` (thiếu bản dịch thì dùng `vi`). Admin nhóm menu **Giao diện**: **Slide banner** (`SlideResource`, slug `slide`, chỉ type slide), **Banner** (trang form `App\Filament\Pages\Banners`, slug `banner`: banner đầu trang dự phòng `hero_*` + banner báo giá `quote_*`, lưu ở `settings`), **Khối trang chủ** (`HomeBlockResource`, mọi loại trừ slide — `HomeBlockType::blockCases()`). Seeder mẫu: `DemoHomeBlockSeeder` / `RemoveDemoHomeBlockSeeder` (nội dung `[MẪU]`/`[SAMPLE]`). KHÔNG bịa nhận xét khách hàng / đối tác.

**Hệ thống**

- `settings`: key / value / `locale` nullable (hotline, Zalo, WhatsApp, email, mã số thuế `tax_code` — hiện ở trang Liên hệ + footer + JSON-LD taxID, địa chỉ, tên công ty, mã GA4…).
- `redirects`: `old_url`, `new_url`, `status_code` (301/302), `hits`, `last_hit_at`, `is_auto`, `is_active`, `created_by`. Đổi slug của bản dịch **đã xuất bản** → tự tạo 301 (trait `RedirectsOnSlugChange` trên model `*Translation`, URL theo mẫu `config/public_urls.php` — giao diện public phải dùng cùng mẫu này qua `App\Support\PublicUrl`). Chống chuỗi: lưu A→B mà B→C thì thành A→C, các dòng X→A tự đổi thành X→C; đổi slug quay lại tên cũ thì xóa redirect đang chiếm URL đó. Middleware toàn cục `HandleRedirects` (chỉ GET/HEAD, bỏ qua admin/livewire/uploads, giữ query UTM, đếm lượt). Seeder mẫu: `DemoRedirectSeeder` / `RemoveDemoRedirectSeeder` (đường dẫn cũ chứa `mau-demo`).
- `leads`: `locale`, `type` (quote / dealer / export_rfq / sample / oem), `status` (new / contacted / quoted / won / lost / spam), `assigned_to`, `notes`, `name`, `company`, `company_website`, `phone`, `email`, `country`, `province_state`, `product_id` nullable, `product_interest`, `quantity`, `destination_port`, `incoterm`, `message`, `attachments` (bảng phụ `lead_attachments`), `consent`, `source_url`, `referrer`, `utm_source`, `utm_medium`, `utm_campaign`, `gclid`, `ip`, `user_agent`, `quoted_at` (tự ghi khi chuyển sang `quoted`).
  - Nhãn trạng thái trong admin: new = **Mới**, contacted = **Đã liên hệ**, quoted = **Đã gửi báo giá**, won = **Chốt đơn**, lost = **Không thành công**, spam = **Spam**.
  - Yêu cầu báo giá từ form public là lead `type = quote` (xem mục 8a).
  - Đã làm (Module 12): enum `App\Enums\LeadStatus` / `LeadType` (nhãn tiếng Việt); `lead_attachments` (disk `local` riêng tư, tải qua route admin `filament.admin.lead-attachments.download`, KHÔNG vào thư viện media); tạo lead → `Lead::notifyAdmins()` ghi thông báo chuông ngay (`notifyNow`, không qua queue); `quoted_at` tự ghi khi chuyển sang `quoted`; CSV UTF-8 BOM, SĐT dạng `="0..."` để Excel giữ số 0. Seeder mẫu: `DemoLeadSeeder` / `RemoveDemoLeadSeeder`.
- `users`: thêm cột `role` (admin / sales_vi / sales_export — enum `App\Enums\UserRole`) và `is_active` (tắt = không đăng nhập được). Phân quyền bằng Policy: `AdminOnlyPolicy` (sản phẩm, nội dung, media… đăng ký ở AppServiceProvider), `LeadPolicy` (sale chỉ xem/sửa lead đúng ngôn ngữ, chỉ admin xóa), `UserPolicy` (chỉ admin; không tự xóa / tự đổi vai trò / tự khóa). Trang Cài đặt, Thư viện media: chỉ admin. Lead lọc bằng `Lead::visibleTo($user)`; chuông lead mới gửi cho admin + sale đúng ngôn ngữ.

## 7. Quản trị Filament

- Đường dẫn admin lấy từ `.env` `ADMIN_PATH` (mặc định `quan-tri`), không dùng `/admin`. Giao diện admin tiếng Việt.
- Mọi trường dịch nằm trong **Tabs "Tiếng Việt" / "English"** trên cùng một form. Viết một helper/trait dùng chung để load/lưu bản dịch Astrotomic cho mọi Resource.
- Slug tự sinh khi gõ tên (chỉ khi slug còn trống), sửa được.
- Nội dung dài (mô tả chi tiết sản phẩm, nội dung bài viết…) dùng field `App\Filament\Forms\Components\CkEditor` (CKEditor 5 bản GPL, cài qua npm, build bằng Vite: `resources/js/ckeditor.js`, cần `npm run build`). Ảnh trong nội dung chèn bằng nút "Chèn ảnh từ thư viện" (popup media chung), lưu đường dẫn tương đối `/uploads/…`. Có màu chữ / màu nền chữ (style inline) và cỡ chữ (class `text-small`, `text-big`, `text-huge`): giao diện public cần CSS cho các class này. Khi hiển thị public phải lọc HTML (chống XSS) nhưng giữ lại các style/class trên.
- Nhóm menu: **Sản phẩm** (Danh mục, Sản phẩm, Thuộc tính), **Nội dung** (Bài viết, Danh mục tin, Trang, FAQ, Tài liệu, Menu, Thư viện media), **Giao diện** (Slide banner, Banner, Khối trang chủ), **Khách hàng** (Lead), **Menu** (thêm sau Module 15, theo yêu cầu chủ dự án)

- `menus`: `key` unique (giao diện gọi theo key), `name`. Menu hệ thống `header`, `footer` (`Menu::SYSTEM_MENUS`, tạo bằng `MenuSeeder`): không xóa, không đổi key. Admin tạo thêm menu khác được.
- `menu_items` (+ `_translations`: `label` nullable, `url` (chỉ loại tự nhập), `is_visible` riêng từng ngôn ngữ): `menu_id`, `parent_id` (tối đa `MenuItem::MAX_DEPTH` = 3 cấp), `type` (enum `App\Enums\MenuItemType`: home, products_index, product_category, product, news_index, news_category, post, page, custom), `linkable` đa hình (morph map thêm `post`, `news_category`), `open_in_new_tab`, `show_children` (tự liệt kê danh mục con), `sort_order`, `is_active`. Nhãn trống = lấy tên mục được trỏ tới. Mục trỏ tới nội dung chưa xuất bản / đang tắt / đã xóa tự ẩn ở ngôn ngữ đó; xóa mục cha thì mục con lên cấp trên.
- Giao diện public lấy menu bằng `Menu::tree('header', $locale)` → mảng `label`, `url`, `new_tab`, `type`, `children` (đã lọc). URL theo `config/public_urls.php` (có thêm `home`, `products_index`, `news_index`). Admin: Nội dung → Menu (sắp xếp bằng nút Lên/Xuống, cột Hiện VI/EN có tooltip lý do ẩn).

**Hệ thống** (Cài đặt, Redirect, Người dùng).
- Form sản phẩm gồm 3 khu vực:
  - **Thông tin chung**: danh mục, mã, tab Việt/Anh cho tên, slug, mô tả, SEO; nổi bật, bật/tắt.
  - **Gallery**: nút "Thêm ảnh" mở popup thư viện media (upload / chọn nhiều ảnh), kéo-thả sắp xếp, chọn ảnh đại diện, alt Việt/Anh.
  - **Thuộc tính**: Repeater, nút "+" thêm dòng; mỗi dòng = Select thuộc tính + ô giá trị tiếng Việt (bắt buộc) + ô giá trị tiếng Anh (tùy chọn); thuộc tính đã chọn không hiện lại ở dòng khác; Select có nút tạo thuộc tính mới ngay tại chỗ; kéo-thả sắp xếp.
- Lead: lọc theo ngôn ngữ, loại, trạng thái, người phụ trách, khoảng ngày; badge số lead mới; `sales_vi` chỉ thấy lead `vi`, `sales_export` chỉ thấy lead `en`; xuất CSV.
  - Trang xem/sửa lead: sửa thông tin khách (họ tên, SĐT, email, công ty…), đổi trạng thái (Mới → Đã liên hệ → Đã gửi báo giá → Chốt đơn / Không thành công / Spam), chọn người phụ trách, ghi chú nội bộ. Hiển thị nguồn (trang gửi form, sản phẩm quan tâm, UTM) chỉ để xem.
  - Nút nhanh trên danh sách và trang sửa: "Đánh dấu đã gửi báo giá" (status = quoted, ghi `quoted_at`).
- Dashboard: lead mới theo ngày, theo loại, theo ngôn ngữ. Đã làm (Module 15): `App\Filament\Pages\Dashboard` có bộ lọc khoảng thời gian (trait `HasDashboardPeriod`); widget trong `app/Filament/Widgets` (thống kê lead, biểu đồ theo ngày tách VI/EN, theo loại, theo trạng thái, lead mới nhất — đều lọc `Lead::visibleTo`, không tính spam trừ biểu đồ trạng thái); widget nội dung (sản phẩm, bài viết, tài liệu, redirect) chỉ admin.
- Cài đặt: một trang Filament dạng form (không phải bảng CRUD).

## 8. Form & lead (public — làm sau admin)

- Form Việt: báo giá, đăng ký đại lý. Form Anh: RFQ xuất khẩu, xin mẫu, OEM.
- Validate phía server, honeypot, rate limit; CAPTCHA chỉ bật khi bị spam. KHÔNG có checkbox đồng ý chính sách bảo mật (chủ dự án quyết định bỏ, 14/12/2026) — lead lưu `consent = false`.
- Lưu lead vào database; **không gửi email thông báo** — thông báo trong admin (badge số lead mới trên menu + thông báo chuông Filament) + **Zalo Bot** (thêm 15/12/2026, xem mục 12). Trang cảm ơn riêng từng form.

### 8a. Form yêu cầu báo giá (làm sau Module 12 và giao diện public)

- Một form dùng chung (Blade component), đặt ở 3 chỗ: **trang chủ**, **trang liên hệ**, **popup "Nhận báo giá"** mở từ nút trên header / nút nổi ở mọi trang public (cả `/vi` và `/en`).
- Trường: **Họ tên**, **Số điện thoại**, **Email**, **Nội dung** (đã bỏ checkbox đồng ý chính sách theo yêu cầu chủ dự án). **Bắt buộc: họ tên + số điện thoại** (đã chốt); email và nội dung tùy chọn. Validate SĐT: bản `vi` theo số Việt Nam (0xxxxxxxxx hoặc +84…), bản `en` cho phép số quốc tế.
- Tự ghi kèm (ẩn): `locale`, `source_url`, `referrer`, UTM, `gclid`, `ip`, `user_agent`; mở popup từ trang sản phẩm thì tự gắn `product_id`.
- Gửi xong: lưu lead `type = quote`, `status = new` → thông báo trong admin (badge + chuông, **không gửi email**) → thông báo cảm ơn (popup) hoặc trang cảm ơn; bắn sự kiện GA4 `submit_quote`.
- Chống spam như mục 8 (honeypot, rate limit). Gửi bằng Livewire hoặc form POST thường, không SPA.
- Trong admin: lead mới hiện ở **Khách hàng → Lead** (badge số mới), nhân viên cập nhật thông tin và trạng thái "Đã gửi báo giá" như mục 7.

## 9. SEO kỹ thuật + AI (làm sau admin)

- JSON-LD: Organization, LocalBusiness (bản vi), Product, BreadcrumbList, FAQPage, Article. Không điền giá/đánh giá giả.
- OG/Twitter Card riêng từng ngôn ngữ; ảnh WebP, responsive, lazy-load, alt song ngữ; 404 song ngữ.
- robots.txt cho phép GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, PerplexityBot, Google-Extended; admin bảo vệ bằng đăng nhập + noindex. `llms.txt` ở thư mục gốc.
- GA4 + sự kiện: click_call, click_zalo, click_whatsapp, submit_quote, submit_dealer, submit_rfq, download_catalog.
- Core Web Vitals tốt trên mobile; cache trang public (trừ `/` và trang có form).
- Nội dung dễ trích dẫn: mở đầu trả lời thẳng, H2/H3 dạng câu hỏi, bảng thông số bằng HTML thật.

## 10. Lộ trình — giai đoạn ADMIN, chia module

Mỗi module chỉ tạo đúng migration/model/màn hình của module đó (database tạo dần). **Chỉ làm module chủ dự án yêu cầu**, xong thì dừng lại chờ kiểm tra; không tự làm module tiếp theo.

| # | Module | Nội dung | Tiêu chí kiểm tra |
|---|---|---|---|
| 0 | Khởi tạo dự án | Kiểm tra PHP/extension, tạo Laravel 13 trong thư mục hiện tại, MySQL, Filament 5, Git, `ADMIN_PATH=quan-tri`, admin tiếng Việt, tài khoản admin | Đăng nhập được `/quan-tri` |
| 1 | Cài đặt chung | Trang form settings: tên công ty Việt/Anh, hotline, Zalo, WhatsApp, email, địa chỉ, GA4 | Lưu xong tải lại vẫn còn |
| 2 | Danh mục sản phẩm | Khung song ngữ dùng chung (trait/helper Tabs Việt/Anh, slug tự sinh) + Resource danh mục | Slug tự sinh không dấu, trùng slug báo lỗi |
| 2b | Thư viện media | Bảng `media`, trang Thư viện media, popup chọn file + field `MediaPicker`, WebP + kích thước; ảnh OG danh mục dùng MediaPicker | Thư mục, upload/chọn nhiều/chuyển/xóa trong popup, file lưu .webp |
| 3 | Thuộc tính | Resource thuộc tính, tên Việt/Anh, sắp xếp | Thêm được Chất liệu, Size… |
| 4 | Sản phẩm — thông tin chung | Resource sản phẩm, lọc theo danh mục | Thêm/sửa/xóa, lọc đúng |
| 5 | Sản phẩm — gallery | Chọn nhiều ảnh từ thư viện media, sắp xếp, ảnh đại diện, alt | Thêm ảnh qua popup, đổi thứ tự được |
| 6 | Sản phẩm — thuộc tính | Repeater thuộc tính như mục 7 | Size = 18mm, không chọn trùng |
| 7 | Danh mục tin tức | Cha/con, Việt/Anh | Hiển thị đúng cây |
| 8 | Bài viết | Nội dung, ảnh bìa, ngày đăng, SEO, sản phẩm liên quan | Viết bài 2 ngôn ngữ |
| 9 | Trang tĩnh | Trang hệ thống theo `key` | Sửa được từng trang |
| 10 | FAQ | Gắn trang/sản phẩm/danh mục | Hiện đúng chỗ gắn |
| 11 | Tài liệu | Catalogue/spec sheet theo ngôn ngữ | Upload PDF, tải được |
| 12 | Lead & yêu cầu báo giá (admin) | Bảng `leads`, danh sách (seed `[MẪU]`), lọc, trang sửa thông tin khách, trạng thái tiếng Việt, nút "Đánh dấu đã gửi báo giá", người phụ trách, ghi chú, badge, CSV | Sửa lead, đổi sang "Đã gửi báo giá" có `quoted_at`; lọc đúng; CSV mở được Excel |
| 13 | Người dùng & phân quyền | admin / sales_vi / sales_export | Sale chỉ thấy lead đúng ngôn ngữ |
| 14 | Redirect | Thủ công + tự 301 khi đổi slug | Đổi slug sinh dòng redirect |
| 15 | Dashboard | Thống kê lead, sản phẩm, bài viết | Số liệu khớp |

Sau giai đoạn admin (chưa làm khi chưa được yêu cầu): route `{locale}` + giao diện public → **form yêu cầu báo giá (mục 8a: trang chủ, trang liên hệ, popup mọi trang)** → các form lead khác (mục 8) → SEO/sitemap/schema/robots/llms.txt → tự chuyển ngôn ngữ theo Cloudflare → deploy.

Thư mục dự án: `C:\xampp\htdocs\smacus`. Database đề xuất: `smacus`.

## 11. Cách làm việc

- Trước mỗi bước: nói ngắn sẽ làm gì. Sau mỗi bước: chạy `php artisan migrate` (KHÔNG `migrate:fresh` — database đã có dữ liệu thật) và script kiểm tra phù hợp, báo kết quả, hướng dẫn chủ dự án mở trình duyệt kiểm tra, rồi đề nghị commit.
- Không xóa database hay chạy lệnh phá hủy dữ liệu thật mà không hỏi.
- Gặp lỗi môi trường (thiếu extension, sai PATH) thì giải thích và hướng dẫn sửa, không tự đổi stack.

## 12. Trạng thái hiện tại (cập nhật 14/12/2026) — đọc để làm tiếp

**Giai đoạn ADMIN đã xong: Module 0 → 15 + Quản lý menu** (xem `git log`). Ngoài lộ trình đã làm thêm: CKEditor 5 cho nội dung dài; seeder demo `DemoCatalogSeeder` (4 danh mục `mau-demo-*`, 20 sản phẩm `MAU-*`), `DemoPostSeeder` (15 bài `mau-demo-tin-*`), `DemoLeadSeeder` (15 lead `[MẪU]`/`[SAMPLE]`), `DemoRedirectSeeder` (15 redirect `mau-demo`) — mỗi cái có `Remove…Seeder` tương ứng. Thương hiệu đã chốt: **Smacus**.

**Giao diện public — P1 (khung) đã làm:** bố cục tham khảo https://template-lamy-house.mysapo.net/ (chỉ lấy bố cục/màu, không lấy ảnh/nội dung): thanh trên cùng (điện thoại, email, giờ làm việc + **chọn ngôn ngữ** thay mục "Tài khoản"), header tối + menu `Menu::tree('header')` + nút "Nhận báo giá", footer tối, nút liên hệ nổi (gọi / Zalo / WhatsApp / báo giá — thay giỏ hàng). Màu theo logo (xanh navy) ở `resources/css/app.css`: `brand` #2b7fd4, `brand-dark` #193c6a (màu logo), `brand-light` #6aaef0 (chữ nhấn trên nền tối), `ink` #10264a, `ink-soft` #163362, `topbar` #0b1b36, `paper` #eef2f8; font Barlow Condensed + Roboto + Dancing Script (`font-script`, dòng 2 slogan). Logo: media #71 (navy, `logo_id`), #72 (trắng cho nền tối, `logo_dark_id`). Layout `resources/views/components/layouts/site.blade.php` (prop `alternates` = URL trang tương ứng ngôn ngữ kia), dữ liệu chung `App\View\Composers\SiteComposer`, chuỗi cố định `lang/{vi,en}/site.php`. Route: `/` → cookie `site_locale` hoặc `/vi` (P8 làm nhận diện quốc gia), `/ngon-ngu/{locale}?to=` ghi cookie, nhóm `{locale}` + middleware `locale`, `RedirectTrailingSlash`, 404 song ngữ. Cài đặt thêm: logo, logo nền tối, giờ làm việc, Facebook, slogan (`slogan_title` — phần `*...*` tô màu; `slogan_subtitle`), `footer_about`. Ảnh/chữ banner (`hero_image_id`, `hero_title`, `hero_subtitle`, `quote_image_id`, `quote_title`, `quote_text`) sửa ở Giao diện → Banner. Trang chủ `Site\HomeController` theo đúng thứ tự bản tham khảo: slider banner (khối Slide: ảnh lớn, tự chạy 6 giây, vuốt được; chưa có slide thì dùng banner trong Cài đặt) → quy trình (khối Step) → băng chuyền danh mục (nền tối) → sản phẩm tiêu biểu có tab theo danh mục (6 SP, mã + 2 thuộc tính đầu) → băng chuyền công trình (bài thuộc chuyên mục slug vi `cong-trinh`, chưa có thì tin mới) → đối tác → khách hàng nói gì → điểm mạnh → slogan → banner báo giá `#bao-gia` (form thật ở P5). Khu không có dữ liệu tự ẩn. JS băng chuyền `[data-carousel]/[data-track]/[data-prev]/[data-next]`, tab `[data-tabs]/[data-tab]/[data-panel]` ở `resources/js/app.js`. Footer: dòng menu `footer` → 3 cột (logo + giới thiệu + MXH; thông tin công ty; 2 bài mới) → bản quyền. Trang con: xem đoạn dưới.

**Trang con P2–P4 đã làm** (bố cục theo bản tham khảo): route sinh tự động từ `config/public_urls.php` trong `routes/web.php` (cùng mẫu với redirect; đường dẫn giống nhau ở 2 ngôn ngữ thì gộp 1 route; trang tĩnh `/{locale}/{slug}` đăng ký cuối). `Site\ProductController` (tất cả sản phẩm / danh mục: sidebar cây danh mục, sắp xếp `?sort=default|newest|name`, 12 SP/trang, FAQ danh mục; chi tiết: gallery, thông số, nút báo giá / gọi / Zalo, tab Mô tả – Thông số – FAQ – Tài liệu (PDF theo ngôn ngữ), sản phẩm liên quan), `Site\NewsController` (tin tức / chuyên mục / chi tiết, sidebar chuyên mục + bài mới, sản phẩm trong bài, bài liên quan), `Site\PageController` (trang tĩnh + FAQ; trang `contact` có khung thông tin liên hệ). Nội dung không hiển thị được (tắt / nháp / đã xóa / bài chưa tới ngày) → 404: `PublicUrl::visible()` (cùng quy tắc với menu). Nút đổi ngôn ngữ: `PublicUrl::alternates([model, cha, 'products_index'…])`. Thẻ dùng chung `App\Support\SiteCards`. HTML từ CKEditor lọc bằng `App\Support\HtmlSanitizer::clean()` (DOMDocument, giữ màu chữ/nền, cỡ chữ, bảng, ảnh, video YouTube/Vimeo). Banner "Nhận báo giá" `#bao-gia` nằm trong layout (mọi trang), dữ liệu `$site['quote']`. Component: `x-site.breadcrumb`, `product-card`, `post-card`, `pagination`, `faq-list`, `sidebar-tree`.

**P5 Form yêu cầu báo giá đã làm** (mục 8a): component `x-site.quote-form` (họ tên + SĐT bắt buộc; SĐT `vi` = 0xxxxxxxxx / +84…, `en` = số quốc tế; email, nội dung; KHÔNG có checkbox đồng ý — chủ dự án bỏ, lead lưu `consent = false`). 3 chỗ: trong banner "Nhận báo giá" ở trang chủ (layout prop `quoteForm`), trong trang Liên hệ (banner tắt: prop `quoteBanner`), popup `<dialog id="quote-dialog">` ở mọi trang — mở bằng mọi nút `data-event="open_quote"`; nút ở trang sản phẩm có `data-product-id` / `data-product-name` → tự gắn sản phẩm. `Site\QuoteController`: POST `quote_submit` (`/vi/bao-gia`, `/en/quote`; rate limit `quote` 3/phút + 20/ngày/IP ở AppServiceProvider), trang cảm ơn `quote_thanks` (noindex) khi gửi không qua JS. Chống spam: ô bẫy `fax_number` + mã thời gian mã hóa `ts` (gửi < 3 giây = bot) → giả vờ thành công, không lưu. Lead `type=quote`, `status=new` → `Lead::created` tự báo chuông. JS (`resources/js/app.js`): gửi bằng fetch, lỗi hiện dưới từng ô, cảm ơn tại chỗ, sự kiện `submit_quote` vào `dataLayer`/`gtag`; UTM + gclid + referrer lần vào đầu lưu localStorage `smacus_attr` 30 ngày.

**P6 Các form khác đã làm** (mục 8): định nghĩa ô ở `App\Support\LeadForms` (form `dealer`, `export-rfq`, `sample`, `oem` → loại lead, sự kiện GA4 `submit_dealer` / `submit_rfq` / `submit_sample` / `submit_oem`, ô bắt buộc). Component `x-site.lead-form form="…"`, controller `Site\LeadFormController` (POST `lead_submit` `/vi/gui-yeu-cau/{form}`, `/en/request/{form}`; cảm ơn riêng `lead_thanks` `/vi/cam-on/{form}`, `/en/thank-you/{form}`, noindex). Phần chống spam / nguồn UTM / sản phẩm dùng chung với form báo giá: trait `Site\Concerns\HandlesLeadForms`; chung rate limit `quote`. Vị trí: trang hệ thống `dealer` → form đại lý, `export` → RFQ, `oem` → OEM (cả 2 ngôn ngữ, chỉ hiện khi trang đã xuất bản; trang có form riêng thì ẩn banner báo giá); nút "Request a sample" + popup chỉ ở trang sản phẩm `en`. Popup dùng `x-site.form-dialog name="…"` (mở bằng nút `data-event="open_{name}"`). RFQ / OEM cho đính kèm tối đa 3 file × 10 MB (PDF, ảnh, Excel, Word) → `lead_attachments` disk `local` (`storage/app/private/lead-attachments/Y/m`), chỉ admin tải. Middleware `locale` gỡ tham số `{locale}` khỏi route → controller lấy ngôn ngữ bằng `app()->getLocale()`, không khai báo `$locale` trong hàm.

**P7 SEO đã làm** (mục 9): `App\Support\Seo` (URL tuyệt đối theo `APP_URL`, `Seo::pair()` = cặp URL vi/en khi cả 2 bản hiển thị, ảnh OG, các khối JSON-LD; không có giá/đánh giá). Controller truyền mảng `seo` (hreflang, image, type, schema, home) → layout xuất canonical (bỏ query, giữ `?page=N`), hreflang vi-VN/en-US/x-default=en (chỉ trang 1, chỉ khi đủ 2 bản), OG/Twitter, JSON-LD Organization mọi trang + WebSite/LocalBusiness (vi) ở trang chủ + Product / Article theo trang; `x-site.breadcrumb` và `x-site.faq-list` tự đẩy BreadcrumbList / FAQPage vào `@stack('jsonld')`. Trang noindex (cảm ơn, 404) không có canonical. `Site\SeoController`: `/sitemap.xml` (index), `/sitemap-vi.xml`, `/sitemap-en.xml` (kèm xhtml:link khi đủ 2 bản), `/robots.txt` (cho phép bot AI; KHÔNG ghi đường dẫn admin), `/llms.txt` — sinh động, đã xóa `public/robots.txt`. GA4: mã ở Cài đặt (`ga4_measurement_id`, chỉ nhận `G-…`) → layout chèn gtag; JS bắn `click_call` / `click_zalo` / `click_whatsapp` / `download_catalog` theo `data-event`. Admin có meta noindex (render hook). Lưu ý test: `SiteComposer` là singleton → script test nhiều request phải `app()->forgetInstance(SiteComposer::class)` sau khi đổi Cài đặt.

**P8 đã làm:** trang `/` (`Site\LanguageController::root`): cookie `site_locale` → `CF-IPCountry` (VN → `/vi`, nước khác → `/en`; XX/T1 bỏ qua) → Accept-Language → `/en`; 302 + `no-store`; `GEO_FAKE_COUNTRY` (config `site.geo_fake_country`) chỉ có tác dụng khi KHÔNG phải production; bot (User-Agent) không bị chuyển hướng: thấy trang chọn ngôn ngữ `site.language-select` (noindex, follow). Cache toàn trang: `App\Support\PageCache` + middleware toàn cục `CachePublicPage` (sau `HandleRedirects`, trước session) → cache store `pages` (file `storage/framework/cache/pages`); chỉ GET 200 HTML dưới `/vi`, `/en`; query giữ `page`, `sort`, bỏ qua utm/gclid…, query khác → không cache; không cache `/`, trang cảm ơn, 404. Bật/tắt `PAGE_CACHE` (trống = chỉ bật ở production), `PAGE_CACHE_TTL` (mặc định 12 giờ, tự ngắn lại theo bài hẹn giờ). Lưu/xóa bất kỳ model `App\Models\*` (trừ Lead, LeadAttachment, User, Redirect; bỏ qua thay đổi chỉ ở bộ đếm hits / download_count) → xóa toàn bộ cache (`Event::listen('eloquent.saved: *')` ở AppServiceProvider). Khóa cache gồm thời điểm build `public/build/manifest.json`; `php artisan optimize` / `optimize:clear` / `page-cache:clear` đều xóa cache trang. Form trong trang cache: JS gọi `GET /csrf-token` lấy mã mới ngay trước khi gửi; gửi lỗi không JS → quay lại trang kèm `?form_error=1` (`PageCache::errorUrl`, chỉ cùng host) để không lấy bản cache.

**Báo lead qua Zalo Bot** (15/12/2026): `App\Services\ZaloBot` gọi API bot.zaloplatforms.com (`https://bot-api.zaloplatforms.com/bot<token>/<method>`, POST JSON; bot chỉ nhắn được cho người đã nhắn bot trước — chat_id lấy bằng `getUpdates`, chưa hỗ trợ nhóm). Admin **Hệ thống → Báo lead qua Zalo** (`App\Filament\Pages\ZaloNotifications`, slug `bao-lead-zalo`, chỉ admin): bật/tắt, token (lưu mã hóa bằng APP_KEY — đổi APP_KEY/sang server có APP_KEY khác thì nhập lại token), người nhận (tên, chat_id, phạm vi Mọi lead / chỉ vi / chỉ en, bật/tắt), nút Kiểm tra kết nối / Lấy người vừa nhắn bot / Gửi tin thử. Settings: `zalo_bot_enabled`, `zalo_bot_token`, `zalo_bot_recipients` (JSON). `Lead::created` (khi không `$muteNotifications`) → `app()->terminating()` → `ZaloBot::notifyLead()` gửi sau khi đã trả trang; lỗi Zalo chỉ ghi log (ẩn token), không ảnh hưởng lưu lead. Test: `Http::fake`; gọi `app()->terminate()` nhiều lần trong 1 script thì phải xóa `terminatingCallbacks` (reflection) giữa các lần.

**Mẫu giao diện** (chốt 14/12/2026): giao diện hiện tại = **Mẫu 1** (tông navy theo logo), git tag `mau-1` (commit c063934, đã đẩy GitHub). **Mẫu 2** đã làm: cùng tông màu Mẫu 1, nhưng header nền trắng + logo màu xanh (`logo_id`) cho nổi logo; thanh trên cùng, menu điện thoại, footer giữ nền tối. Cả hai mẫu chung code: `App\Support\SiteTheme` (danh sách mẫu, `current()`, `lightHeader()`), cài đặt `site_theme`, admin **Giao diện → Mẫu giao diện** (`App\Filament\Pages\Themes`, slug `mau-giao-dien`, chỉ admin); layout đọc `$site['theme']`. **Mẫu 3** đã làm: bảng màu theo trang tham khảo (header/menu #18191b, thanh trên cùng + bản quyền #333, footer #252525, nút vàng chanh #cedf02 chữ tối, rê chuột #a8b502, chữ nhấn trên nền trắng olive đậm #7a8400), header tối + logo trắng. **Mẫu 4 — Ngũ hành** (18/12/2026, yêu cầu của sếp chủ dự án; logo navy giữ nguyên, header trắng như Mẫu 2): Thủy = navy (nền tối, giống Mẫu 1), Kim = trắng/bạc (`paper` #f2f3f5), Thổ = vàng (nút `brand` #eeaf39, rê chuột #d4952a, chữ trên nút tối), Mộc = xanh ngọc (chữ nhấn `accent` #13795b, trên nền tối #5cc9a1), Hỏa = đỏ son (`fire` #c0392b — token mới `text-fire` / `text-fire-light`, mặc định các mẫu khác = accent-dark / brand-light; dùng cho biểu tượng gọi điện, hotline); vạch 5 màu `--wuxing-bar` dưới `.section-title` và dưới header. Bảng màu đổi bằng biến CSS: `<html data-theme="…">` + khối `html[data-theme="mau-3"] { --color-… }` cuối `resources/css/app.css`. Token màu (dùng đúng khi viết giao diện mới): `bg-brand` / `bg-brand-dark` = nền nhấn (chữ trên nó dùng `text-on-brand`, KHÔNG `text-white`); `text-accent` / `text-accent-dark` = chữ nhấn trên nền sáng; `text-brand-light` = chữ nhấn trên nền tối; `bg-ink` / `bg-ink-soft` / `bg-topbar` = nền tối; `--color-glow` = vệt sáng gradient. Thêm mẫu mới: thêm vào `SiteTheme::THEMES`, thêm khối biến màu trong app.css (nếu đổi màu) và/hoặc xử lý header trong layout (class Tailwind phải viết đầy đủ, không ghép chuỗi động).

**Bước tiếp theo** (khi chủ dự án nói "làm tiếp"): deploy (cần chủ dự án thuê hosting trước). Đã chốt: giữ cấu trúc đường dẫn `config/public_urls.php`, x-default = EN, domain smacus.vn.
- Đề xuất chưa trả lời: đổi nhãn toggle "Xuất bản bản English"; cho OG danh mục sản phẩm dùng chung VI/EN như sản phẩm; bỏ trang hệ thống `contact` nếu không cần.

**Dữ liệu thật của chủ dự án — không được xóa/sửa khi test:** user `thang` (admin), sản phẩm SO991 (danh mục "Tấm Nội Thất"), ảnh/PDF trong thư viện media + thư mục Sanpham, Tai-lieu, 5 thuộc tính (Kích thước, Chất liệu, Độ dày, Độ bền, Công nghệ sản xuất), trang Cài đặt.

**Ghi chú kỹ thuật đã rút ra:**
- Test bằng script PHP độc lập (bootstrap app, `Filament::setCurrentPanel`, `auth()->login`, `Livewire::test`): chụp số lượng trước, chỉ xóa dữ liệu test do script tạo, so lại sau. `Livewire::test` KHÔNG ném lỗi 403/404 → kiểm tra quyền bằng HTTP thật (`app(Http\Kernel)->handle(Request::create(url))`); đổi user thì `auth()->logout(); app('auth')->forgetGuards()`.
- Closure của Filament được truyền tham số **theo tên**: dùng đúng `$query`, `$record`, `$state`… (vd. `modifyQueryUsing(fn (Builder $query) => …)`); đặt tên khác (`$q`) sẽ nhận Builder rỗng → lỗi 500.
- Script test gửi form qua `Http\Kernel`: đặt `$app['env'] = 'testing'` SAU bootstrap để bỏ qua CSRF (không có thì 419); IP giả qua `REMOTE_ADDR` để không dính rate limit; dọn `RateLimiter::clear('quote-m:<ip>')`.
- Thông báo database của Filament mặc định đi qua queue → dùng `$user->notifyNow($notification->toDatabase())`.
- Astrotomic `deleteTranslations()` nạp lại quan hệ, làm mất thay đổi chưa lưu → dùng `Bilingual::forgetTranslation()`. Không có scope `whereTranslationIn` → dùng `whereHas('translations', …)`.
- PowerShell: Composer nuốt ký tự `^` → dùng `~X.Y`. Không dùng hàm chỉ có ở PHP 8.4 (vd. `mb_ucfirst`).
- Sau khi sửa `resources/js/ckeditor.js` hoặc CSS: `npm run build`; sau khi cập nhật Filament / sửa `resources/css/media-library.css`: `php artisan filament:assets`.

**Chuyển máy:** xem `docs/CHUYEN-MAY.md` (gói zip gồm code + `.git` + `.env` + `public/uploads` + file đính kèm lead + bản sao database; khôi phục bằng `scripts/khoi-phuc.ps1`).
