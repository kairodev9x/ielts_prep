# ADR-0015: Tự viết State machine trong Shared thay cho spatie/laravel-model-states

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Quy ước yêu cầu mọi vòng đời (`ImportJob`, `ExamVersion`, `Attempt`, `WritingSubmission`) đi qua State class. Dự kiến dùng `spatie/laravel-model-states`, nhưng kiểm tra ở M0-03 cho thấy:

- Chỉ bản 2.13.0 trở lên hỗ trợ Laravel 13, và các bản này yêu cầu **PHP ^8.4**.
- Bản 2.12.x trở xuống chỉ hỗ trợ tới Laravel 12.
- Máy dev dùng PHP 8.3.6 (bản có sẵn của Ubuntu 24.04).

## Quyết định
Tự viết một state machine nhỏ trong `Domain\Shared\States` (M0-05):

- `abstract class State`: mỗi state là một class con `final`; giá trị lưu DB là chuỗi snake_case (`name()`).
- Mỗi họ state khai báo transition hợp lệ tập trung tại base class của họ (ví dụ `ExamVersionState::transitions()` trả `[Draft::class => [Published::class]]`).
- `canTransitionTo(string $state): bool` và `transitionTo(string $state): State`; chuyển không hợp lệ ném `InvalidStateTransition` (kế thừa `DomainException`).
- Custom cast `StateCast` để gán vào model (`casts(): ['state' => ExamVersionState::class]` hoặc cast tường minh).
- Code dùng `instanceof` hoặc method trên State, không so sánh chuỗi.

Unit test cho base class và cho bảng transition của từng họ state.

## Hệ quả
- Không thêm dependency; khoảng 100–150 dòng code + test.
- Không có các tính năng nâng cao của spatie (transition class có side effect, event tự động). Side effect đặt trong Action, đúng với quy ước hiện tại.
- API cố ý giống spatie (`canTransitionTo`, `transitionTo`) để sau này đổi sang spatie ít tốn công.

## Phương án đã cân nhắc
- **Nâng PHP lên 8.4** (PPA ondrej/php) để dùng spatie: thêm nguồn apt ngoài, lệch với PHP của Ubuntu; có thể xem lại khi cần PHP 8.4 vì lý do khác.
- **Enum + if/else trên cột status:** vi phạm quy ước, logic chuyển trạng thái rải rác.
