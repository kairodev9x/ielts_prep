# ADR-0001: Modular monolith theo domain, phong cách Laravel Beyond CRUD

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
App có 5 vùng nghiệp vụ rõ ràng (Import, Exam, Practice, Assessment, LearnerProfile) và là dự án portfolio phát triển lâu dài, chủ yếu bằng vibe code với Claude Code. Cần cấu trúc đủ chắc để AI không làm rối ranh giới, nhưng không chậm như DDD đầy đủ.

## Quyết định
- Một ứng dụng Laravel, code chia theo domain trong `backend/src/Domain/<X>`; adapter hạ tầng ở `src/Support`; HTTP ở `src/App`.
- Eloquent model nằm trong domain (không tách persistence model).
- Namespace PSR-4: `App\` → `src/App`, `Domain\` → `src/Domain`, `Support\` → `src/Support`. App path của Laravel dời sang `src/App` (`useAppPath`).
- Ranh giới được Deptrac kiểm tra trong CI và qua hook sau mỗi lần sửa file.

## Hệ quả
- Dùng trọn hệ sinh thái Laravel: Eloquent, Policy, API Resource, factory, queue.
- Domain phụ thuộc Eloquent; test domain phần lớn cần database. Chấp nhận.
- Cần reference implementation (domain Exam, M1) làm mẫu để AI copy.

## Phương án đã cân nhắc
- **DDD chuẩn (Symfony + Doctrine, hoặc Laravel + mapper tự viết):** domain thuần, nhưng chậm và nhiều boilerplate cho side project.
- **Laravel CRUD truyền thống (`app/Models`, fat controller):** nhanh lúc đầu, rối khi Import và LearnerProfile lớn lên; không thể hiện được kỹ năng thiết kế.
