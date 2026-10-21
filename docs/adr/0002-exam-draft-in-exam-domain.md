# ADR-0002: Bản nháp đề nằm trong domain Exam

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Kết quả extract từ PDF cần được người học review và sửa trước khi dùng. Có thể lưu bản nháp trong Import (mô hình riêng) hoặc trong Exam (cùng mô hình với đề thật).

## Quyết định
- Import chỉ lo file PDF, gọi AI và trạng thái `ImportJob`. Kết quả AI là DTO `ExtractedExam`, không lưu thành mô hình câu hỏi riêng.
- Import gọi `Exam\Contracts\CreatesExamDraft` để tạo `ExamVersion` ở state `Draft`. Mọi thao tác sửa và publish nằm trong Exam.

## Hệ quả
- Chỉ một mô hình câu hỏi trong toàn hệ thống.
- Tính năng "tự soạn đề bằng tay" (sau MVP) dùng lại `CreateExamDraft` và màn review.
- `ExtractedExam` (Import) và `ExamDraftData` (Exam) là hai DTO; Import tự map từ cái này sang cái kia.
