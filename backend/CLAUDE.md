# backend/CLAUDE.md

Rule riêng cho backend Laravel 13. Đọc kèm `../CLAUDE.md`, `../docs/ARCHITECTURE.md`, `../docs/CONVENTIONS.md`.

Scaffold ở M0-02 từ `laravel/laravel` v13.11.0 (framework 13.38.0, PHP 8.3.6). Đã bỏ phần frontend của skeleton (Vite, `resources/js|css`, welcome view, `routes/web.php`) và `CLAUDE.md`/`AGENTS.md` của Laravel Boost.

## Lần đầu sau khi clone

```bash
sudo apt install qpdf                         # cắt / đếm trang PDF khi import (ADR-0012)
composer install
cp .env.example .env && php artisan key:generate   # Claude không được ghi .env — người dùng chạy
php artisan migrate
```

## Lệnh

```bash
PHP_INI_SCAN_DIR=":$(pwd)/php" php artisan serve   # API tại http://localhost:8000; php/uploads.ini: upload PDF tới 50 MB (mặc định PHP 2 MB)
php artisan queue:work --queue=ai,default      # worker
php artisan schedule:work                      # scheduler (tự nộp attempt hết giờ)
php artisan test                               # PHPUnit
php artisan test --filter=PublishExamVersion   # chạy một test
php artisan typescript:transform               # sinh frontend/src/types/api/generated.ts (ADR-0016)
vendor/bin/pint                                # format
vendor/bin/deptrac analyse                     # ranh giới domain (config: deptrac.php)
vendor/bin/phpstan analyse --memory-limit=1G   # Larastan level max cho src và tests (config: phpstan.neon); thêm -v để thấy đủ lỗi (laravel/pao chỉ in 30)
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
8. HTTP (nếu task yêu cầu): FormRequest có `toData()`, controller invokable, Resource (Data kế thừa `ApiResource`), route trong `src/App/Learner/routes.php` với `->can()`, Policy, HTTP test (200 / 401 / 404 người khác / 409 / 422), rồi `php artisan typescript:transform` và commit `frontend/src/types/api/generated.ts`.
9. Domain khác cần gọi → thêm interface vào `Contracts/`, binding trong provider.
10. Chạy `../scripts/check.sh`.

## Đặt file ở đâu

| Thứ | Vị trí |
| --- | --- |
| Model, QueryBuilder, State, VO, Cast, Enum, DTO, Action, Event, Listener, Job, Exception | `src/Domain/<X>/<Loại>/` |
| Interface cho domain khác | `src/Domain/<X>/Contracts/` (DTO công khai: `Contracts/Data/`, exception công khai: `Contracts/Exceptions/`) |
| Interface AI (nội bộ) | `src/Domain/Import/Extraction/`, `src/Domain/Assessment/Grading/` |
| Adapter Claude / Mock | `src/Support/Ai/` |
| Controller, Request, Resource, Policy, routes | `src/App/Learner/` (Resource = Data, ADR-0016) |
| Lớp nền response, render lỗi nghiệp vụ | `src/App/Http/Resources/ApiResource.php`, `src/App/Http/Errors/DomainExceptionResponse.php` |
| Service provider, binding, đăng ký listener | `src/App/Providers/` (`<Domain>ServiceProvider` cho binding Contracts) |
| Model `User` (auth) | `src/App/Models/User.php` |
| Action Fortify (đăng ký) | `src/App/Actions/Fortify/` — chỉ cho auth, không phải Action nghiệp vụ |
| Migration | `database/migrations/` (tên bảng theo glossary) |
| Factory | `database/factories/<Domain>/` — model khai báo `newFactory()` |
| Prompt | `resources/prompts/<domain>/<name>.v<N>.md` |
| Config AI / import | `config/ai.php`, `config/import.php` |
| Adapter công cụ ngoài (qpdf) | `src/Support/Pdf/` — interface ở domain (`Domain\Import\Pdf\PdfPages`) |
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
| Sửa `deptrac.php` / `phpstan.neon` / `pint.json` để hết lỗi | Sửa code; nếu rule sai thì hỏi + ADR |
| `@phpstan-ignore`, baseline, ép kiểu `(string)` chỉ để PHPStan im | Sửa nguyên nhân (type thật, DTO, validate) |
| Gọi Claude API thật trong test | Mock adapter hoặc `Http::fake()` |
| `/** "Đổi tên" in the library (SPEC US-21): 204, … */` trên controller | Không docblock; status đọc được trong code |
| `// SPEC US-30 AC3: …`, `(ADR-0007)` cuối câu, `// ADR-0007, SPEC US-30.` đầu file test | Chỉ giữ phần "vì sao"; ADR chỉ khi code trông như sai nếu không biết quyết định |
| `$attempt->raw_score ?? throw new LogicException(...)` lặp trong nhiều Resource | Bất biến kiểm một lần ở model / VO |
| Một dòng 150+ ký tự với 3 lời gọi lồng nhau | Biến trung gian; mỗi tham số / mỗi lời gọi một dòng |
| Chép nguyên một comment sang Action của domain khác | Viết lại theo ngữ cảnh, hoặc bỏ |

## Laravel 13 — kết quả kiểm chứng

- ✅ `useAppPath()` trong `bootstrap/app.php` (gọi sau `create()`): `app_path()` = `src/App`, namespace `App\`, `make:*` sinh file vào `src/App`. `make:*` **không** biết `src/Domain` — class domain tạo tay theo `docs/CONVENTIONS.md`.
- ✅ Attribute `#[UseEloquentBuilder]` có sẵn (`Illuminate\Database\Eloquent\Attributes`) → dùng cho query builder riêng; Larastan hiểu.
- ⚠️ `#[UseFactory]` cũng có, nhưng Larastan 3.13 chỉ suy ra kiểu `Model::factory()` từ method `newFactory()` (hoặc tên mặc định `Database\Factories\<Model>Factory`) → model domain khai báo `protected static function newFactory(): XFactory`.
- ✅ Test chạy trên MySQL `ielts_prep_test`; cấu hình DB và `APP_KEY` riêng cho test nằm trong `phpunit.xml`, không cần `.env`.
- ✅ Testsuite: `Domain` (`tests/Domain`), `App` (`tests/App`) và `Support` (`tests/Support` — adapter, chạy công cụ thật như qpdf).
- ⚠️ Discovery command mặc định nhìn `app/Console/Commands` (app path chỉ đổi sau `create()`) → `bootstrap/app.php` đăng ký `src/App/Console/Commands` bằng `withCommands()`. Lịch chạy trong `routes/console.php` (`practice:submit-overdue` mỗi phút).
- ⚠️ Pint (`php_unit_method_casing`) đổi tên mọi method bắt đầu bằng `test` trong class test thành snake_case — kể cả helper private (`testAttempt()` → `test_attempt()`, lời gọi không đổi theo). Đặt tên helper không bắt đầu bằng `test`.
- Output của `php artisan test` và `pint` ở dạng JSON gọn (package dev `laravel/pao` có sẵn trong skeleton).
- Package (M0-03, `composer require --dry-run`, cài chung không xung đột):

  | Package | Bản | Kết luận | Cài ở |
  | --- | --- | --- | --- |
  | `laravel/sanctum` | 4.3.3 | Dùng | M0-06 |
  | `laravel/fortify` | 1.41.0 | Dùng (kéo theo `laravel/passkeys`, thư viện QR cho 2FA) | M0-06 |
  | `larastan/larastan` (dev) | 3.13.0 (PHPStan 2.3.1) | Dùng | M0-04 |
  | `deptrac/deptrac` (dev) | 4.7.2 | Dùng | M0-04 |
  | `spatie/laravel-data` | 4.23.0 | Dùng | M0-05 |
  | `spatie/laravel-typescript-transformer` (dev) | 3.3.0 | Dùng (kéo theo hạ `jetbrains/phpstorm-stubs` 2025.3) | M1-08 |
  | `spatie/laravel-model-states` | 2.13+ cần PHP 8.4 | **Không dùng** → tự viết (ADR-0015) | — |

## Hook đang bật

- Sau mỗi lần sửa file `.php` trong `backend/`: Pint tự format.
- Sau mỗi lần sửa file trong `backend/src/`: Deptrac chạy; vi phạm sẽ được báo lại ngay → sửa code luôn.
- Không được sửa file `.env` (hook chặn). Thêm biến mới vào `.env.example` và báo người dùng.
