# ADR-0020: Xoá tài khoản — App điều phối, mỗi domain tự xoá dữ liệu của mình

- Trạng thái: Chấp nhận
- Ngày: 2026-10-29

## Bối cảnh
SPEC US-04 (M10) cho người học xoá tài khoản cùng toàn bộ dữ liệu, kể cả file PDF đã tải lên.
- Mọi bảng dữ liệu người học có FK `learner_id → users.id` không cascade (ADR-0006). Xoá dòng `users` trước sẽ bị DB chặn.
- `User` thuộc App (ADR-0010); domain chỉ biết `learner_id`.
- Giữa các domain không có FK (ADR-0014), nên thứ tự xoá giữa các domain không quan trọng. Trong một domain thì bảng con có `cascadeOnDelete` theo bảng cha.

## Quyết định
- Mỗi domain có một Action `Erase<…>Of` (ví dụ `EraseImportsOf`, `EraseExamsOf`) xoá mọi dữ liệu của người học trong domain đó. Action là nội bộ domain: chỉ App gọi, nên không cần Contract.
- `DELETE /api/user` kiểm mật khẩu hiện tại (FormRequest), rồi `App\Actions\Account\DeleteAccount` chạy trong **một transaction** gọi lần lượt Action của các domain và xoá dòng `users`. Lỗi ở bất kỳ bước nào → rollback, không mất gì.
- File PDF không nằm trong transaction: Import đọc danh sách file từ `source_documents` (disk + đường dẫn) rồi xoá chúng trong `DB::afterCommit()`. Rollback thì file còn nguyên. Xoá file lỗi sau commit chỉ để lại file mồ côi, không làm hỏng dữ liệu.
- App xoá luôn session và token đặt lại mật khẩu của người học (bảng hạ tầng của auth, không thuộc domain nào).
- Xoá xong: đăng xuất, huỷ session. Email được giải phóng, đăng ký lại được.
- Không phát event: không domain nào cần phản ứng, và các domain đã bị xoá dữ liệu cùng lúc.

## Hệ quả
- Thêm bảng dữ liệu người học mới thì phải thêm vào Action xoá của domain đó. Test `DeleteAccount` tạo dữ liệu ở mọi domain rồi kiểm không còn dòng nào có `learner_id` đó trong mọi bảng có cột này (đọc từ schema), nên quên một bảng sẽ làm test đỏ.
- Job / listener đang chờ trong queue (extract, chấm Writing, cập nhật mastery) có thể chạy sau khi dữ liệu đã bị xoá. Chúng sẽ không tìm thấy bản ghi hoặc vướng FK `users` và fail mà không ghi gì. Chấp nhận được.
- Xoá là vĩnh viễn, không có thời gian chờ hay khôi phục.

## Phương án đã cân nhắc
- **Đổi FK sang `cascadeOnDelete`:** ít code, nhưng việc xoá ẩn trong schema, không xoá được file, và phải sửa FK của mọi bảng bằng migration mới.
- **Event `LearnerDeleted`, mỗi domain tự nghe:** event phát sau commit, mà dòng `users` không xoá được khi dữ liệu còn. Event đồng bộ trước khi xoá thì phải đặt class event ở Shared và vẫn cần thứ tự xoá rõ ràng; gọi Action trực tiếp dễ đọc hơn.
- **Xoá mềm tài khoản:** giữ dữ liệu người học đã yêu cầu xoá, trái với AC3.
