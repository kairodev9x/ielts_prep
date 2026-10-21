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

## Hệ quả
- Production phải phục vụ SPA và API cùng domain (hoặc subdomain + cấu hình `SANCTUM_STATEFUL_DOMAINS`).
- Fortify và Sanctum phải hỗ trợ Laravel 13 — kiểm tra ở M0-03 cùng các package khác.
