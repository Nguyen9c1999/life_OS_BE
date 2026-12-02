# LifeOS API

Source BE nằm riêng tại `D:\projects\life_OS_BE`. Source Vue ở `D:\projects\lifeOS`.

Laravel 12 (phù hợp PHP 8.2 hiện có), MySQL 8, Sanctum cookie/session. Không dùng bearer token hay lưu mật khẩu trong FE. API đã có auth, dữ liệu chuẩn hóa cho 9 module và đồng bộ workspace cho Vue hiện tại.

## Chạy local

Máy hiện đã có vendor, .env, APP_KEY và migration trên MySQL database `lifeos`. Không có tài khoản mặc định; tạo tài khoản tại màn hình FE. Tài khoản mới có workspace rỗng; dữ liệu demo cũ chỉ nhập khi người dùng chọn trong Cài đặt.

Nếu PHP/Composer đã có trong PATH:

```powershell
cd D:\projects\life_OS_BE
composer install
# Khi clone mới: copy .env.example .env, sửa DB, rồi php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Máy Laragon hiện tại chưa có php trong PATH, có thể chạy trực tiếp:

```powershell
cd D:\projects\life_OS_BE
& 'C:\laragon\bin\php\php-8.2.34-Win32-vs16-x64\php.exe' artisan serve --host=127.0.0.1 --port=8000
```

Ở terminal khác, chạy `npm run dev` trong source FE và mở `http://127.0.0.1:5173`. Vite proxy /api và /sanctum sang port 8000. BE không cần npm install/build.

Cấu hình local: MySQL `127.0.0.1:3306`, database `lifeos`, user `root`, password trống theo Laragon đang chạy. Đổi trong .env nếu môi trường khác. .env không được commit. Database `lifeos_testing` dành riêng cho tests, không dùng để nhập dữ liệu thật.

## Auth và reset mật khẩu

- Đăng ký, đăng nhập, nhớ phiên, auth/me và đăng xuất. Password hash; session cookie HttpOnly, CSRF bắt buộc cho SPA mutations; regenerate session sau login/register.
- Quên mật khẩu trả thông báo chung để không tiết lộ tài khoản. Reset token dùng một lần, có hạn; đổi mật khẩu hủy các session cũ.
- Local dùng MAIL_MAILER=log: link reset ở storage/logs/laravel.log, không gửi email thật. Cấu hình SMTP thật trước khi sử dụng gửi mail.
- Production: APP_ENV=production, APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true; cấu hình FRONTEND_URL, SANCTUM_STATEFUL_DOMAINS và CORS đúng domain; dùng DB user riêng. Cookie auth SPA cần cùng top-level domain hoặc reverse proxy.

## API và lưu dữ liệu

Xem **[docs/API.md](docs/API.md)** cho hợp đồng đang triển khai, khác với tài liệu ý tưởng API giai đoạn đầu ở FE.

Dữ liệu nằm ở các bảng domain với UUID, user_id, foreign keys, casts, unique constraints. Workspace PUT là adapter cho FE hiện dùng state tập trung: validate toàn bộ, upsert/prune theo user trong một transaction, kiểm tra If-Match và owner. Không lưu toàn bộ ứng dụng vào một cột JSON; chỉ các cấu trúc phù hợp như draft buổi tập và danh sách exercise_ids của lịch tập dùng JSON.

Workspace version và X-Workspace-Owner ngăn tab cũ ghi đè hoặc ghi dưới tài khoản vừa đổi cookie. API riêng cho từng resource vẫn dùng được để chuyển dần FE sang gọi mutation nhỏ. Snapshot đầy đủ phù hợp dữ liệu cá nhân; sync incremental, idempotency outbox và hàng đợi lớn chưa được triển khai.

## Kiểm tra

```powershell
php artisan test
php vendor/bin/pint --test
composer validate --strict
composer audit
php artisan migrate:status
php artisan route:list --path=api
```

PHPUnit dùng MySQL `lifeos_testing` và RefreshDatabase; có guard trước migrate để chỉ chạy trên tên database kết thúc _testing. Không chạy migrate:fresh trên database ứng dụng. Chỉnh thông số test trong phpunit.xml cho máy khác; không trỏ test vào DB thật.

Tests bao phủ auth/reset, toàn bộ module qua workspace, rollback dữ liệu lỗi, isolation giữa tài khoản và nested resources, stale owner/version, checkin idempotent, nutrition totals, finance totals và draft buổi tập.

## Cấu trúc

- app/Models: Eloquent models theo domain và ownership scope.
- app/Http/Controllers: auth, CRUD resources, dữ liệu con, sức khỏe/ngày, workspace/profile.
- app/Http/Requests: validation.
- app/Services: registry rules, record persistence, codec camelCase/snake_case, snapshot và statistics.
- app/Http/Middleware/WorkspaceVersion.php: khóa profile, version/owner và transaction rollback kể cả response lỗi.
- database/migrations: schema MySQL, UUID, relationships, unique keys.
- tests/Feature: kiểm thử trên MySQL thật.

AI Coach hiện vẫn là mô phỏng có ghi nhãn ở FE, hội thoại lưu trong MySQL qua workspace. Chưa tích hợp mô hình AI, upload ảnh/wearable, push notification, flashcard, rich text hoặc xuất file qua queue. Không cần AI API key để chạy bản hiện tại.
