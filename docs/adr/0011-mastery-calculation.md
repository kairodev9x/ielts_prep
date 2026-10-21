# ADR-0011: Tính mức thành thạo bằng tỉ lệ đúng trên cửa sổ gần nhất

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
LearnerProfile cần chỉ ra dạng câu và tiêu chí Writing yếu. Mô hình phức tạp (IRT, Bayesian Knowledge Tracing) cần nhiều dữ liệu và khó giải thích cho người học.

## Quyết định
Đặt sau interface `MasteryCalculator` để thay sau này. Bản MVP:

- **Reading, theo `QuestionType`:** `mastery = số câu đúng / số câu` trên **20 câu gần nhất** của dạng đó (các attempt đã chấm). Lưu kèm `sample_size`.
- **Điểm yếu (Reading):** `sample_size ≥ 8` và `mastery < 0.6`. Danh sách điểm yếu sắp tăng dần theo mastery.
- **Writing, theo `WritingCriterion`:** trung bình band của tiêu chí đó trên **5 bài gần nhất**. Điểm yếu: có ≥ 3 bài và thấp hơn trung bình 3 tiêu chí còn lại từ 0.5 band trở lên.
- Các con số 20 / 8 / 0.6 / 5 / 3 / 0.5 là hằng số có tên trong code, chỉnh được sau khi có dữ liệu thật.
- Cập nhật bằng listener khi có `AttemptScored` / `EssayGraded`, idempotent theo attempt/submission.

## Hệ quả
- Dễ giải thích ("bạn đúng 9/20 câu Matching Headings gần nhất").
- Không phân biệt độ khó đề; chấp nhận cho MVP.
