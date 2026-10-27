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

## Cập nhật 2026-10-27 (người dùng duyệt)
- **Chấm theo nhóm câu:** interface đổi thành `score(QuestionGroupSnapshot, array<int, string> $answers): array<int, bool>` — chấm cả nhóm một lần, vì có dạng mà các câu phụ thuộc nhau.
- **Một policy chung cho hầu hết các dạng:** khi làm M3-04, mọi dạng Reading MVP chấm giống hệt nhau (khớp một đáp án chấp nhận qua `AnswerKey::accepts`; giới hạn số từ đã nằm trong `AnswerKey`), nên chỉ có `AcceptedAnswerPolicy` chấm từng câu. Resolver vẫn `match` đủ mọi `QuestionType`, dạng có luật riêng thêm policy riêng.
- **"Choose TWO" (`MultipleChoiceMulti`) dùng `AnyOrderLettersPolicy`:** đáp án in kiểu "14–15 IN EITHER ORDER B, D" là *tập chữ của cả nhóm*, không phải một chữ cho mỗi số. Một câu đúng khi chữ của nó nằm trong tập đó và chưa câu nào trước trong nhóm dùng chữ ấy — B, D đúng 2 dù đặt ở câu nào; B, B chỉ đúng 1. Màn kết quả hiện cả tập chữ cho mỗi câu của nhóm.

