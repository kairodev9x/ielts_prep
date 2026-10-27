# ADR-0006: Mọi model dữ liệu người học mang learner_id từ ngày đầu

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Ban đầu chỉ tác giả dùng, nhưng thư viện đề là riêng từng người (nguyên tắc sản phẩm 3). Thêm quyền sở hữu sau này là thay đổi schema và query lớn.

## Quyết định
- Mọi bảng dữ liệu người học có `learner_id` (FK `users.id`, index): exams, exam_versions, import_jobs, attempts, writing_submissions, learner_profiles, masteries…
- Bảng con (sections, questions, attempt_answers) kế thừa quyền sở hữu qua cha trong cùng domain; vẫn thêm `learner_id` khi bảng đó được query độc lập.
- Mọi query builder có `ownedBy()`. Controller dùng Policy; truy cập tài nguyên người khác trả 404.
- Trong domain dùng tên `learner_id`, không `user_id`.

## Hệ quả
- Có test 404 (người khác) cho mọi endpoint.
- Không có tính năng chia sẻ đề; nếu sau này cần thì viết ADR mới.
