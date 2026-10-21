# ADR-0007: Hai chế độ làm bài Practice / Test

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Quyết định
- `Attempt` có `mode` (enum `AttemptMode`).
- **Practice:** một section, không giới hạn giờ, có thể bỏ dở và quay lại.
- **Test:** full đề, `deadline = started_at + thời lượng chuẩn` (Reading 60 phút) do server tính lúc start.
- Invariant của `Attempt`:
  - Không lưu câu trả lời sau khi đã nộp.
  - Chế độ Test: không nhận câu trả lời sau `deadline` (cho phép trễ vài giây để bù độ trễ mạng; số giây ghi trong code).
  - Quá deadline mà chưa nộp → tự nộp bằng scheduled command chạy mỗi phút, và kiểm tra ngay khi có request tới attempt đó.
- Frontend hiển thị đồng hồ theo `deadline` từ server, không tự đếm làm nguồn sự thật.

## Hệ quả
- Cần chạy scheduler khi dev (`php artisan schedule:work`) để test tự nộp; test tự động dùng `travelTo()`.
- Thời gian làm từng passage (phục vụ cá nhân hoá) đo bằng thời điểm autosave đầu/cuối của từng section; độ chính xác vừa đủ cho MVP.
