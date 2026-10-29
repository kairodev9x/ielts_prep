# Architecture Decision Records

Mỗi quyết định kiến trúc một file `NNNN-ten-ngan.md`. Không sửa ADR đã `Chấp nhận`; muốn đổi thì viết ADR mới với trạng thái `Thay thế ADR-XXXX` và cập nhật trạng thái ADR cũ.

Mẫu:

```markdown
# ADR-NNNN: Tiêu đề

- Trạng thái: Đề xuất | Chấp nhận | Thay thế bởi ADR-XXXX
- Ngày: YYYY-MM-DD

## Bối cảnh
Vấn đề, ràng buộc.

## Quyết định
Làm gì, cụ thể.

## Hệ quả
Được gì, mất gì, việc phải làm theo.

## Phương án đã cân nhắc
(nếu có)
```

| # | Quyết định | Trạng thái |
| --- | --- | --- |
| [0001](0001-modular-monolith.md) | Modular monolith theo domain, phong cách Laravel Beyond CRUD | Chấp nhận |
| [0002](0002-exam-draft-in-exam-domain.md) | Bản nháp đề nằm trong domain Exam | Chấp nhận |
| [0003](0003-immutable-published-versions.md) | Phiên bản đề đã publish là bất biến | Chấp nhận |
| [0004](0004-exam-module.md) | Exam có Module Academic / General Training | Chấp nhận |
| [0005](0005-answer-key-and-scoring-policy.md) | AnswerKey là value object, ScoringPolicy là strategy | Chấp nhận |
| [0006](0006-learner-id-everywhere.md) | Mọi model mang `learner_id` từ đầu | Chấp nhận |
| [0007](0007-practice-and-test-modes.md) | Hai chế độ Practice / Test | Chấp nhận |
| [0008](0008-ai-behind-interfaces.md) | AI sau interface, output validate thành DTO, prompt là file | Chấp nhận |
| [0009](0009-database-queue.md) | Queue driver `database` | Chấp nhận |
| [0010](0010-auth-sanctum-fortify.md) | Auth: Sanctum SPA + Fortify headless | Chấp nhận |
| [0011](0011-mastery-calculation.md) | Mastery = tỉ lệ đúng trên 20 câu gần nhất | Chấp nhận |
| [0012](0012-import-limits.md) | Giới hạn import và chọn khoảng trang | Chấp nhận |
| [0013](0013-frontend-stack.md) | Stack frontend (Tailwind v4, React Router, TanStack Query, ESLint strict + a11y) | Chấp nhận |
| [0014](0014-cross-domain-references.md) | Tham chiếu chéo domain chỉ bằng ID, bề mặt công khai = Contracts + Events | Chấp nhận |
| [0015](0015-hand-written-state-machine.md) | Tự viết State machine trong Shared (spatie/laravel-model-states cần PHP 8.4) | Chấp nhận |
| [0016](0016-api-responses-as-data-with-generated-types.md) | Response API là Data object; type TypeScript sinh tự động | Chấp nhận |
| [0017](0017-answer-key-in-shared.md) | AnswerKey và WordLimit nằm trong Shared (thay một phần 0005) | Chấp nhận |
| [0018](0018-practice-recommendations-in-learner-profile.md) | Gợi ý luyện tập nằm trong LearnerProfile, đọc passage qua contract `PublishedPassageReader` của Exam | Chấp nhận |
| [0019](0019-question-numbers-follow-position.md) | Trong bản nháp, số câu suy từ vị trí và tự đánh lại khi thêm / xoá câu hoặc nhóm | Chấp nhận |
| [0020](0020-account-deletion.md) | Xoá tài khoản: App điều phối, mỗi domain tự xoá dữ liệu của mình trong một transaction | Chấp nhận |
| [0021](0021-archive-exams-instead-of-deleting.md) | Ẩn đề thay vì xoá đề | Chấp nhận |
