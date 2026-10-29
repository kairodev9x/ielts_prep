# ADR-0019: Trong bản nháp, số câu suy từ vị trí và tự đánh lại

- Trạng thái: Chấp nhận
- Ngày: 2026-10-29

## Bối cảnh
M8 cho phép thêm và xoá nhóm câu, câu hỏi trong bản nháp (SPEC US-12 AC7, US-13). Áp dụng cho cả đề tự soạn lẫn đề import (AI có thể bỏ sót câu).

Hiện tại `questions.number` là số in trên đề (1–40). Số này duy nhất trong cả version: `CreateExamDraft` kiểm, DB chỉ có unique `(question_group_id, number)`. Thứ tự câu trong nhóm cũng đọc theo `number`.

Khi thêm hoặc xoá câu ở giữa đề, có hai cách giữ số câu:
- **Người học tự nhập số:** dễ trùng hoặc hở số, nên publish hay bị chặn.
- **Hệ thống tự đánh lại:** người học không phải nghĩ tới số câu.

Người dùng chọn cách thứ hai (2026-10-29).

## Quyết định
- Trong bản nháp, số câu là **thứ tự** của câu trong cả version: theo `sections.position`, rồi `question_groups.position`, rồi thứ tự hiện tại của câu trong nhóm. Câu đầu là 1, các câu sau liên tục.
- Action nào đổi cấu trúc (thêm / xoá nhóm hoặc câu) cũng gọi `ExamVersion::renumberQuestions()` trong cùng transaction. Số chỉ được ghi khi thực sự đổi.
- Unique `(question_group_id, number)` được giữ. Không cần vùng số tạm: unique chỉ tính trong một nhóm, và trong một nhóm thứ tự câu không đổi. Câu nào phải **tăng** số thì ghi từ câu cuối lên; câu nào phải **giảm** số thì ghi từ câu đầu xuống. Số đích của mỗi câu luôn là số chưa ai giữ vào lúc ghi.
  - Không dùng vùng tạm vì cột `number` là `unsignedTinyInteger` (≤ 255). Đề import có thể có số tới 200 (`ExtractedExam`), nên "số + khoảng dời" có thể tràn cột.
- Vị trí nhóm trong passage cũng được dồn lại liên tục sau khi xoá nhóm.
- Thêm nhóm / câu chỉ thêm vào **cuối** passage / nhóm. Không có thao tác đổi thứ tự.
- Bản nháp không được vượt quá `ExamVersion::REQUIRED_QUESTION_COUNT` (40) câu. Thêm vượt mức → lỗi nghiệp vụ, không lưu gì.
- Version đã publish không bị đụng tới (ADR-0003): `GuardsPublishedVersion` chặn mọi thay đổi. Số câu của version publish là số người học đã làm bài, và không bao giờ đổi.

## Hệ quả
- Không bao giờ có số câu trùng hay hở. Luật publish "đủ 40 câu" tương đương "có câu 1..40".
- Một lần thêm / xoá có thể ghi lại nhiều câu (mỗi câu tối đa một lần ghi), chấp nhận được.
- Đáp án và câu trả lời trong attempt gắn với **id** câu, không với số, nên đánh lại số trong bản nháp không ảnh hưởng gì.
- Đề import mà AI đánh số lệch (ví dụ bắt đầu từ 14 vì chỉ chọn trang Passage 2) sẽ được đánh lại từ 1 ngay lần đầu sửa cấu trúc. Đây là hành vi mong muốn, vì đề làm trên web luôn bắt đầu từ câu 1.

## Phương án đã cân nhắc
- **Thêm cột `position` cho câu, số in giữ riêng:** thêm một cột và hai khái niệm cho cùng một thứ. Đề làm trên web không cần số in khác số thứ tự.
- **Người học tự nhập số:** xem Bối cảnh.
