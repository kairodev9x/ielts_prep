# ADR-0017: AnswerKey và WordLimit nằm trong Shared

- Trạng thái: Chấp nhận (thay một phần ADR-0005)
- Ngày: 2026-10-22

## Bối cảnh
ADR-0005 đặt `AnswerKey` trong domain Exam. Nhưng luật so khớp đáp án (bỏ qua hoa thường, trim, gộp khoảng trắng, nhiều đáp án chấp nhận, giới hạn từ) được dùng ở hai nơi:
- **Exam:** kiểm đáp án lúc tạo / sửa bản nháp.
- **Practice (M3):** chấm câu trả lời.

Practice không được dùng code nội bộ của Exam (ADR-0014). Vì vậy ở M1-07, `QuestionSnapshot` chỉ mang dữ liệu thô. Nếu giữ như vậy, Practice phải viết lại luật so khớp, và hai bản có thể lệch nhau: đáp án được chấp nhận lúc review nhưng bị chấm sai lúc làm bài.

## Quyết định
- `AnswerKey`, `WordLimit` và `AnswerKeyCast` chuyển sang `Domain\Shared\ValueObjects` (cast ở `Casts/`). Chúng là ngôn ngữ chung như `QuestionType`.
- `QuestionSnapshot` mang thẳng `AnswerKey`. Practice chấm bằng `$question->answerKey->accepts($answer)`; ScoringPolicy (ADR-0005) gọi vào đó thay vì tự so chuỗi.
- Phần còn lại của ADR-0005 giữ nguyên: ScoringPolicy là strategy theo `QuestionType` trong Practice.

## Hệ quả
- Một luật so khớp duy nhất; sửa một chỗ thì cả review lẫn chấm điểm đổi theo.
- Bỏ `WordLimitSnapshot` (M1-07).
- Shared lớn thêm hai VO. Chỉ đưa vào Shared thứ mà từ hai domain trở lên cần dùng cùng luật.

## Phương án đã cân nhắc
- **Practice tự viết lại so khớp từ dữ liệu thô:** giữ nguyên ADR-0005 nhưng trùng logic, dễ lệch.
