# ADR-0021: Ẩn đề thay vì xoá đề

- Trạng thái: Chấp nhận
- Ngày: 2026-10-29

## Bối cảnh
SPEC US-22 (M11): người học muốn dọn thư viện. Nhưng một đề đã làm thì có dữ liệu ở domain khác trỏ tới id của nó:
- Practice: `attempts.exam_version_id`, `section_id`, `attempt_answers.question_id`.
- LearnerProfile: `question_outcomes.question_id`, và mastery được tính từ các outcome đó.
- Import: `import_jobs.exam_id`.

Không có FK chéo domain (ADR-0014), nên xoá đề sẽ để lại id treo. Màn kết quả (S-31) và lịch sử làm bài (S-32) cần đọc lại nội dung đề.

## Quyết định
- Đề có cột `archived_at` (nullable). **Ẩn** = đặt thời điểm, **Hiện lại** = đặt null. Không có xoá vĩnh viễn từng đề.
- Đề ẩn: không có trong danh sách chính của thư viện, không có trong `PublishedPassageReader` (gợi ý luyện tập).
- Không đổi gì khác: phiên bản, nội dung, attempt, outcome, mastery giữ nguyên. Đề ẩn vẫn mở được bằng id (kết quả cũ, lịch sử) và vẫn làm tiếp được attempt dở.
- Ẩn là trạng thái của đề, độc lập với vòng đời `Draft → Published` của phiên bản, nên không dùng State machine.

## Hệ quả
- Dữ liệu chỉ mất thật khi xoá tài khoản (ADR-0020).
- Đề ẩn vẫn sửa được bản nháp nếu người học mở trực tiếp; chấp nhận, vì không có hại.
