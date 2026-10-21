# backend/CLAUDE.md

Rule riêng cho backend Laravel 13. Đọc kèm `../CLAUDE.md`, `../docs/ARCHITECTURE.md`, `../docs/CONVENTIONS.md`.

> Viết trước khi scaffold. Task M0-02 phải cập nhật mục Lệnh và mục Laravel 13 theo thực tế.

## Lệnh

```bash
php artisan serve                              # API tại http://localhost:8000
php artisan queue:work --queue=ai,default      # worker
php artisan schedule:work                      # scheduler (tự nộp attempt hết giờ)
php artisan test                               # PHPUnit
php artisan test --filter=PublishExamVersion   # chạy một test
vendor/bin/pint                                # format
vendor/bin/deptrac analyse                     # ranh giới domain
vendor/bin/phpstan analyse                     # Larastan level max
../scripts/check.sh                            # tất cả các kiểm tra (tạo ở M0-04)
```

DB dev: MySQL 8.0 qua Docker (`docker compose up -d` ở thư mục gốc) tại `127.0.0.1:3307`, user `ielts` / `secret`, database `ielts_prep`; test dùng `ielts_prep_test` (tạo sẵn bởi `docker/mysql/init/`). Root: `root` / `root`. Chỉ là mật khẩu dev local, port chỉ mở trên 127.0.0.1.

## Thêm một use case: checklist

Ví dụ "người học publish một phiên bản đề":

1. Thuật ngữ đã có trong `docs/GLOSSARY.md`? Chưa có → thêm trước.
2. DTO vào: `src/Domain/Exam/Data/PublishExamVersionData.php`.
3. Action: `src/Domain/Exam/Actions/PublishExamVersion.php` — `execute(DTO)`, transaction, phát event.
4. Hành vi nhỏ trên model / transition trên State nếu cần.
5. Event: `src/Domain/Exam/Events/ExamPublished.php` (`ShouldDispatchAfterCommit`, chỉ ID).
6. Exception domain nếu có luật bị vi phạm: `src/Domain/Exam/Exceptions/…`.
7. Test Action: `tests/Domain/Exam/Actions/PublishExamVersionTest.php`.
8. HTTP (nếu task yêu cầu): FormRequest, controller invokable, Resource, route trong `src/App/Learner/routes.php`, Policy, HTTP test (200 / 404 người khác / 422).
9. Domain khác cần gọi → thêm interface vào `Contracts/`, binding trong provider.
10. Chạy `../scripts/check.sh`.

## Đặt file ở đâu

| Thứ | Vị trí |
| --- | --- |
| Model, QueryBuilder, State, VO, Cast, Enum, DTO, Action, Event, Listener, Job, Exception | `src/Domain/<X>/<Loại>/` |
| Interface cho domain khác | `src/Domain/<X>/Contracts/` |
| Interface AI (nội bộ) | `src/Domain/Import/Extraction/`, `src/Domain/Assessment/Grading/` |
| Adapter Claude / Mock | `src/Support/Ai/` |
| Controller, Request, Resource, routes | `src/App/Learner/` |
| Service provider, binding, đăng ký listener | `src/App/Providers/` |
| Model `User` (auth) | `src/App/Models/User.php` |
| Migration | `database/migrations/` (tên bảng theo glossary) |
| Factory | `database/factories/<Domain>/` — model khai báo `newFactory()` |
| Prompt | `resources/prompts/<domain>/<name>.v<N>.md` |
| Config AI / import | `config/ai.php`, `config/import.php` |
| Fixture public / private | `tests/Fixtures/public/`, `tests/Fixtures/private/` (gitignore) |

## Những lỗi Claude hay mắc ở repo này — đừng làm

| Đừng | Làm thế này |
| --- | --- |
| Tạo `app/Models/Exam.php`, `app/Http/Controllers/ExamController.php` | Model trong `src/Domain/Exam/Models/`, controller trong `src/App/Learner/` |
| Logic hoặc query trong controller | Gọi Action; query trong QueryBuilder |
| `$request->all()` / `array $data` truyền vào Action | DTO có kiểu |
| `scopePublished()` | `ExamVersionQueryBuilder::published()` |
| `if ($version->status === 'published')` | State class / `$version->state instanceof Published` |
| `$attempt->examVersion()` (belongsTo sang Exam) | Lưu `exam_version_id`, đọc qua `PublishedExamReader` |
| Listener ở Practice gọi `UpdateMastery` của LearnerProfile | Practice phát `AttemptScored`, LearnerProfile tự nghe |
| `Http::post('https://api.anthropic.com/...')` trong Action | Gọi `ExamExtractor` / `EssayGrader` |
| Prompt viết trong chuỗi PHP | File trong `resources/prompts/` |
| `json_decode` output AI rồi dùng thẳng | Validate → DTO `fromAiResponse()` |
| Job nhận model `new ExtractExamJob($importJob)` | `new ExtractExamJob(importJobId: $importJob->id)` |
| Query thiếu `ownedBy()` | Luôn lọc theo người học |
| Sửa `deptrac.yaml` / `phpstan.neon` để hết lỗi | Sửa code; nếu rule sai thì hỏi + ADR |
| Gọi Claude API thật trong test | Mock adapter hoặc `Http::fake()` |

## Laravel 13 — cần kiểm chứng khi scaffold

- `useAppPath()` để dời app path sang `src/App`.
- Attribute `#[UseEloquentBuilder]` cho query builder riêng (nếu không có: override `newEloquentBuilder()`).
- Hỗ trợ Laravel 13 của: Sanctum, Fortify, Larastan, Deptrac, `spatie/laravel-data`, `spatie/laravel-model-states`, `spatie/typescript-transformer`.

Ghi kết quả vào đây và vào ADR liên quan.

## Hook đang bật

- Sau mỗi lần sửa file `.php` trong `backend/`: Pint tự format.
- Sau mỗi lần sửa file trong `backend/src/`: Deptrac chạy; vi phạm sẽ được báo lại ngay → sửa code luôn.
- Không được sửa file `.env` (hook chặn). Thêm biến mới vào `.env.example` và báo người dùng.
