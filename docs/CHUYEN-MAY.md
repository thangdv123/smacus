# Chuyển dự án Smacus sang máy khác

## Cách khuyên dùng: GitHub + gói dữ liệu riêng

- **Code** nằm ở repo riêng tư `https://github.com/thangdv123/smacus` (remote `origin`, nhánh `main`).
- **Dữ liệu riêng tư** KHÔNG lên GitHub, chuyển bằng USB / ổ cloud riêng trong gói `smacus-du-lieu-rieng-<ngày>.zip`.
  Gói gồm: `.env`, `smacus-database.sql`, `public\uploads\`, `storage\app\private\`, `.claude-memory-backup\`.

Trên máy mới (đã cài đủ phần mềm như mục B bên dưới):
```
cd C:\xampp\htdocs
git clone https://github.com/thangdv123/smacus.git
```
Sau đó:
1. Giải nén gói dữ liệu riêng **chồng vào** `C:\xampp\htdocs\smacus` (gói có sẵn thư mục `smacus\` bên trong).
2. Chạy `powershell -ExecutionPolicy Bypass -File scripts\khoi-phuc.ps1`.
3. Mở Claude Code và nói "làm tiếp".

Làm việc hằng ngày giữa nhiều máy:
- Bắt đầu: `git pull`.
- Xong việc: commit rồi `git push`.
- Database và ảnh upload **không** tự đồng bộ. Cần chuyển thì tạo lại gói dữ liệu riêng: nhờ Claude "đóng gói dữ liệu riêng".

---

## Cách cũ: một gói zip đầy đủ (không cần GitHub)

## A. Trên máy cũ: tạo gói

Gói zip `smacus-chuyen-may-<ngày>.zip` chứa đúng **một thư mục `smacus\`**, gồm:

| Thành phần | Ghi chú |
|---|---|
| Toàn bộ code + `.git` | Giữ nguyên lịch sử commit |
| `.env` | Có `APP_KEY` và mật khẩu: **giữ gói riêng tư**, không gửi công khai |
| `public\uploads\` | Ảnh / PDF của thư viện media (không có trong Git) |
| `storage\app\private\` | File khách gửi kèm lead |
| `smacus-database.sql` | Bản sao toàn bộ database |
| `.claude-memory-backup\` | Ghi chú của Claude Code |

**Không có trong gói** (vì tải lại được): `vendor\`, `node_modules\`, `public\build\`, cache, log.

Tạo lại gói: nhờ Claude "đóng gói chuyển máy". Hoặc tự làm 3 việc:
1. Xuất database bằng phpMyAdmin, lưu thành `smacus-database.sql` trong thư mục dự án.
2. Chép thư mục nhớ `%USERPROFILE%\.claude\projects\c--xampp-htdocs-smacus\memory` vào `smacus\.claude-memory-backup\`.
3. Nén thư mục `smacus`, bỏ `vendor` và `node_modules`.

## B. Trên máy mới

1. **Cài đặt:**
   - **XAMPP** bản PHP 8.4 (hoặc 8.3), cài vào `C:\xampp`.
   - **Composer**, **Node.js** (LTS), **Git**, **VS Code** + extension **Claude Code**.
2. **Bật extension PHP** trong `C:\xampp\php\php.ini`: bỏ dấu `;` trước `extension=intl`, `gd`, `zip`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`.
3. Mở **XAMPP Control Panel**, bấm **Start** cho **MySQL**.
4. **Giải nén** gói zip, đặt thư mục sao cho đường dẫn là **`C:\xampp\htdocs\smacus`**.
   Nên giữ đúng đường dẫn này để Claude Code nhận lại ghi chú.
5. Mở thư mục `C:\xampp\htdocs\smacus` bằng VS Code, mở Terminal (PowerShell) và chạy:
   ```
   powershell -ExecutionPolicy Bypass -File scripts\khoi-phuc.ps1
   ```
   Script tự làm các việc sau:
   - kiểm tra công cụ
   - `composer install`, `npm ci`, `npm run build`
   - nhập database (chỉ khi database trên máy mới **đang trống**, không bao giờ ghi đè)
   - `migrate`, `filament:assets`
   - chép ghi chú của Claude
6. Chạy `php artisan serve`, mở `http://127.0.0.1:8000/quan-tri` và đăng nhập bằng tài khoản cũ.
7. Cấu hình Git (một lần trên máy mới):
   ```
   git config --global user.name "Thang"
   git config --global user.email "<email của anh>"
   ```
8. Mở Claude Code trong VS Code và nói **"làm tiếp"**.
   Claude đọc `CLAUDE.md`, mục 12 "Trạng thái hiện tại", để biết đã xong gì và bước tiếp theo là gì.

## C. Sau khi chuyển xong

- Kiểm tra máy mới chạy ổn một thời gian rồi mới xóa dữ liệu ở máy cũ.
- File `smacus-database.sql` chứa thông tin khách hàng (lead): xóa sau khi khôi phục xong, hoặc cất ở nơi an toàn.
