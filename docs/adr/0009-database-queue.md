# ADR-0009: Queue driver database

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21
- Thay cho quyết định cũ "chưa dùng queue" trong ý tưởng ban đầu.

## Bối cảnh
Import PDF và chấm Writing gọi AI mất từ vài giây đến vài phút, không thể chạy trong request HTTP.

## Quyết định
- Laravel queue, driver `database` trên MySQL sẵn có. Không thêm Redis.
- Hai queue: `ai` (extract, chấm Writing; timeout dài, ít worker) và `default` (listener chéo domain).
- Job chỉ mang ID, idempotent, khai báo `tries`, `backoff`, `timeout`. Hết lượt retry → state `Failed` kèm lý do.
- Dev chạy `php artisan queue:work --queue=ai,default`.
- Test dùng `Queue::fake()` hoặc driver `sync`.

## Hệ quả
- Frontend polling trạng thái (`ImportJob`, `WritingSubmission`) thay vì websocket trong MVP.
- Khi tải lớn hơn có thể đổi sang Redis mà không đổi code job.
