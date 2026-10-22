# ADR-0016: Response API là Data object; type TypeScript sinh tự động

- Trạng thái: Chấp nhận
- Ngày: 2026-10-22

## Bối cảnh
ADR-0013 để ngỏ đến M1-08 cách sinh type TypeScript cho frontend: `spatie/typescript-transformer` đọc được Data object và enum, nhưng **không** đọc được mảng trả về từ `JsonResource::toArray()`. CONVENTIONS yêu cầu không viết tay type trùng với backend.

## Quyết định
- Mọi response API là Data object (`spatie/laravel-data`) kế thừa `App\Http\Resources\ApiResource`, đặt ở `src/App/Learner/Resources/`, tên `…Resource`, dựng bằng `fromModel()`. Không dùng `JsonResource`.
- `ApiResource`:
  - bọc response ngoài cùng thành `{"data": ...}` (`defaultWrap()`), resource lồng bên trong không bọc;
  - collection được controller bọc: `X::collect($items, DataCollection::class)->wrap('data')`;
  - trả 200 cho cả POST sửa trạng thái (laravel-data mặc định 201 cho mọi POST); endpoint tạo mới tự đặt 201.
- Giá trị state đưa ra API qua enum riêng (`ExamVersionStatus`), không lộ tên class State.
- `spatie/laravel-typescript-transformer` 3.3 (dev). Cấu hình ở `App\Providers\TypeScriptTransformerServiceProvider`, được `AppServiceProvider` đăng ký chỉ khi package có mặt (production cài `--no-dev`).
  - Quét `src/App/Learner/Resources` và `src/Domain/Shared/Enums`.
  - Ghi ra `frontend/src/types/api/generated.ts` (một module, `FlatModuleWriter`).
  - Lệnh: `php artisan typescript:transform`.
- `generated.ts` được commit. Prettier và ESLint bỏ qua file này (code sinh ra); `tsc` vẫn kiểm tra kiểu.
- `scripts/check.sh` (bước "backend: api types") và CI sinh lại file rồi so sánh: lệch nghĩa là quên sinh lại sau khi đổi response.
- Frontend dùng type sinh ra (`types/api/learner.ts` re-export `LearnerResource` thành `Learner`) và vẫn parse runtime như cũ.

## Hệ quả
- Đổi response ở backend → chạy `php artisan typescript:transform` → commit `generated.ts`; quên thì check / CI đỏ.
- Cài package kéo theo thay đổi dependency dev: hạ `jetbrains/phpstorm-stubs` 2026.2 → 2025.3 (Deptrac chấp nhận), nâng `nette/schema`, thêm `roave/better-reflection`, `spatie/file-system-watcher`.
- Extension laravel-data sinh thêm type paginator (`LengthAwarePaginator`…) chưa dùng — để nguyên, dùng khi có phân trang.

## Phương án đã cân nhắc
- **Giữ `JsonResource`, viết tay type:** trái CONVENTIONS, dễ lệch giữa backend và frontend.
- **`JsonResource` + docblock `@return array{...}` rồi tự viết bộ sinh type:** thêm công cụ tự làm để bảo trì.
- **OpenAPI (Scribe / Scramble) rồi sinh type từ spec:** thêm package ngoài kế hoạch và một bước trung gian.
