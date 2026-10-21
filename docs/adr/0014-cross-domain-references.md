# ADR-0014: Tham chiếu chéo domain chỉ bằng ID; bề mặt công khai là Contracts + Events

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Nếu domain dùng model và relationship của nhau, ranh giới sẽ mất dần, nhất là khi Claude Code viết code. Cần quy tắc đơn giản đến mức Deptrac kiểm tra được.

## Quyết định
- Bề mặt công khai của một domain chỉ gồm `Contracts/` (interface + DTO trả về) và `Events/`.
- Domain khác cần gọi use case → domain chủ khai báo interface trong `Contracts/`, Action implement, binding trong provider của `App`.
- Chéo domain chỉ lưu ID (`exam_version_id` trong `attempts`). Không Eloquent relationship, không join chéo domain.
- Cột ID chéo domain có index nhưng **không** có FK constraint, để domain có thể tách ra sau này. Ngoại lệ: `learner_id` có FK tới `users`.
- Event chỉ mang ID và scalar/DTO, implement `ShouldDispatchAfterCommit`.

## Hệ quả
- Màn hình cần dữ liệu từ nhiều domain (ví dụ lịch sử attempt kèm tên đề) ghép ở tầng `App` (gọi hai Contracts) hoặc lưu bản sao nhỏ (snapshot tên đề vào attempt lúc start).
- Không có FK nên toàn vẹn chéo domain do code đảm bảo; có test cho các luồng xoá.
