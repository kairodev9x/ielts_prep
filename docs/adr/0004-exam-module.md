# ADR-0004: Exam có Module Academic / General Training

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Bảng quy đổi điểm thô Reading sang band khác nhau giữa Academic và General Training. Listening dùng chung bảng.

## Quyết định
- `Exam` có cột `module` (enum `Shared\Enums\Module`: `academic`, `general_training`), chọn khi import hoặc trong màn review.
- `BandConverter` (Practice) nhận `Module` + `Skill` + `RawScore`.
- Bảng quy đổi là dữ liệu trong code, có comment ghi nguồn chính thức; có unit test cho các mốc.

## Hệ quả
- Practice cần biết module của version, nên `PublishedExamReader` trả về module trong DTO.
