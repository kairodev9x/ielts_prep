# PROGRESS

Cập nhật cuối mỗi phiên. Mới nhất ở trên.

## Trạng thái hiện tại

- **Milestone:** M0 — Chuẩn bị
- **Task tiếp theo:** M0-02 Scaffold Laravel 13 — chờ M0-00
- **Đang vướng:** M0-00 chưa xong — máy dev chưa có PHP, Composer; Node là v10 (cần ≥ 20).

## Nhật ký

### 2026-10-21 (phiên 2)
- Xong M0-01: `git init` (nhánh `main`, chưa commit), `.gitignore`, `.editorconfig`, `docker-compose.yml` (project `ielts-prep`, MySQL 8.0.46, `127.0.0.1:3307`, utf8mb4), script init tạo `ielts_prep_test`. Đã kết nối từ host: thấy cả `ielts_prep` và `ielts_prep_test`.
- Quyết định: đặt `name: ielts-prep` trong compose để volume là `ielts-prep_mysql-data`, không phụ thuộc tên thư mục.

### 2026-10-21
- Xong: tài liệu nền — `CLAUDE.md` (gốc, `backend/`, `frontend/`), `SPEC.md`, `PLAN.md`, `docs/ARCHITECTURE.md`, `docs/CONVENTIONS.md`, `docs/GLOSSARY.md`, `docs/adr/0001`–`0014`.
- Xong: hook trong `.claude/settings.json` — Pint / ESLint sau khi sửa file, Deptrac sau khi sửa `backend/src`, chặn ghi `.env`. Đã test bằng payload giả; hook chặn `.env` đã chạy thật trong phiên.
- Quyết định: xây lại từ đầu, không có code cũ từ ielts-grader; domain Assessment viết mới.
- Quyết định: chốt ADR-0010 (Sanctum + Fortify), 0011 (mastery), 0012 (giới hạn import + chọn trang), 0013 (stack frontend), tên `ielts-prep` / DB `ielts_prep`.
- Quyết định: dùng `scripts/check.sh` thay `make check` (máy không có make).
- Còn mở: cách làm CSS frontend (trước M0-07); nguồn bảng quy đổi band (M3-05); công cụ cắt trang PDF (M2-02).

## Ghi chú (việc thấy cần làm nhưng ngoài phạm vi task)

-
