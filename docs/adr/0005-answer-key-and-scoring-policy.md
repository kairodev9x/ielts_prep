# ADR-0005: AnswerKey là value object, ScoringPolicy là strategy theo QuestionType

- Trạng thái: Chấp nhận — vị trí của `AnswerKey` được thay bởi ADR-0017 (nằm trong Shared)
- Ngày: 2026-10-21

## Bối cảnh
Mỗi dạng câu IELTS có quy tắc chấm khác nhau: TFNG so khớp từ khoá cố định; completion cho phép nhiều đáp án, giới hạn số từ, không phân biệt hoa thường; multiple choice chọn nhiều đáp án tính điểm từng lựa chọn đúng.

## Quyết định
- `AnswerKey` (Exam, value object, cast JSON): danh sách đáp án chấp nhận, `WordLimit` tuỳ chọn. Chuẩn hoá: trim, gộp khoảng trắng, không phân biệt hoa thường.
- `ScoringPolicy` (Practice): interface `score(QuestionSnapshot, string $answer): bool`, mỗi nhóm `QuestionType` một implementation. Resolver chọn policy theo `QuestionType`.
- `QuestionType` là enum trong Shared vì Exam, Practice và LearnerProfile đều dùng.

## Hệ quả
- Thêm dạng câu mới = thêm case enum + một policy + test, không sửa code chấm có sẵn.
- Câu `MultipleChoiceMulti` (chọn 2 trong 5) được mô hình hoá thành nhiều `Question` (mỗi câu một số thứ tự), giống cách đề Cambridge đánh số.
