# ADR-0003: Phiên bản đề đã publish là bất biến

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Người học có thể phát hiện đáp án sai sau khi đã làm bài. Nếu sửa trực tiếp, kết quả chấm cũ và thống kê mastery sẽ không còn khớp với đề.

## Quyết định
- `ExamVersion` ở state `Published` không sửa được (model ném exception, Action kiểm tra state). Từ M1-09 nội dung của nó (section, nhóm, câu) cũng tự chặn ở model — tạo, sửa, chuyển, xoá đều ném `ExamVersionAlreadyPublished` (trait `GuardsPublishedVersion`, thêm một query mỗi lần lưu).
- Sửa đề đã publish = `CreateNewVersionFromPublished` clone thành version `Draft` mới; publish version mới.
- `Attempt` lưu `exam_version_id`, không lưu `exam_id` làm khoá chính để chấm.
- Danh sách đề hiển thị version publish mới nhất.

## Hệ quả
- Lịch sử chấm luôn tái hiện được.
- Tốn thêm dữ liệu khi sửa đề (clone cả version). Chấp nhận: đề nhỏ.
- Chấm lại attempt cũ theo đáp án mới: không làm trong MVP.
