# ADR-0010: Auth bằng Sanctum SPA + Fortify headless

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Frontend là SPA React riêng trong `frontend/`, gọi API JSON. Đăng nhập không phải nghiệp vụ lõi, nên dùng giải pháp có sẵn của Laravel.

## Quyết định
- **Laravel Sanctum** chế độ SPA (session cookie + CSRF), không dùng API token.
- **Laravel Fortify** chế độ headless (`'views' => false`) cho register, login, logout. Reset mật khẩu và xác thực email: sau MVP.
- Dev: Vite proxy `/api` và `/sanctum` sang `http://localhost:8000`, nên frontend và API cùng origin `localhost:5173`, không phải cấu hình CORS.
- `GET /api/me` trả người học hiện tại.
- Không có domain `Identity`; model `User` nằm ở `src/App/Models/User.php` (thuộc App, không thuộc Domain). Domain chỉ biết `learner_id`.

## Triển khai (M0-06)
- Sanctum 4.3 + Fortify 1.41. `bootstrap/app.php` gọi `$middleware->statefulApi()`.
- Fortify: `prefix = api`, `views = false`, chỉ bật `Features::registration()`. Route: `POST /api/register`, `POST /api/login`, `POST /api/logout` (+ 2 route confirm-password Fortify luôn đăng ký, cần đăng nhập). Rate limit login 5 lần/phút theo email + IP.
- Đã xoá các action/migration Fortify không dùng (reset/update password, profile, 2FA, passkeys).
- Không dùng API token: `User` không có `HasApiTokens`, không có bảng `personal_access_tokens`. Test dùng `actingAs($user, 'sanctum')`.
- `config/sanctum.php`: danh sách stateful mặc định có `localhost:5173`; `SANCTUM_STATEFUL_DOMAINS` (chuỗi) ghi đè khi deploy.
- Kiểm chứng bằng HTTP thật (curl): csrf-cookie 204 → register 201 → `/api/me` 200; cùng cookie nhưng Origin lạ → 401; thiếu `X-XSRF-TOKEN` → 419; logout 204 → `/api/me` 401.

## Hệ quả
- Production phải phục vụ SPA và API cùng domain (hoặc subdomain + cấu hình `SANCTUM_STATEFUL_DOMAINS`).
- Fortify và Sanctum phải hỗ trợ Laravel 13 — kiểm tra ở M0-03 cùng các package khác.

## Cập nhật 2026-10-29 (M10)
Bật thêm tính năng Fortify cho SPEC US-02, US-03; quyết định cũ không đổi.
- `Features::updateProfileInformation()` (`PUT /api/user/profile-information`), `Features::updatePasswords()` (`PUT /api/user/password`), `Features::resetPasswords()` (`POST /api/forgot-password`, `POST /api/reset-password`). Action ở `src/App/Actions/Fortify/`.
- Link đặt lại mật khẩu trỏ về SPA (`FRONTEND_URL` + `/reset-password?token=…&email=…`), vì Fortify headless không có trang `password.reset`.
- `POST /api/forgot-password` luôn trả cùng một phản hồi, dù email có tài khoản hay không.
- Chưa bật xác thực email: đổi email không cần xác nhận lại.
- Xoá tài khoản không phải tính năng Fortify: ADR-0020.
