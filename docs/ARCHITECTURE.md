# Kiến trúc

Nguồn gốc: doc "IELTS Prep — Ý tưởng & Kiến trúc" (2026-10-21). File này là bản chính thức trong repo; thay đổi kiến trúc phải đi kèm ADR trong `docs/adr/`.

## 1. Tóm tắt

**Modular monolith chia theo domain** trên Laravel, theo phong cách *Laravel Beyond CRUD*: code chia theo nghiệp vụ, Eloquent nằm trong domain, ranh giới giữa domain được kiểm soát bằng Deptrac trong CI.

Đánh đổi có chủ đích: domain phụ thuộc Eloquent, test domain phần lớn cần database. Đổi lại được tốc độ và trọn hệ sinh thái Laravel (Eloquent, Policy, API Resource, factory, queue). Đã cân nhắc DDD chuẩn (Symfony + Doctrine, hoặc mapper tự viết) và không chọn.

## 2. Phạm vi

**MVP:** Reading + Writing Task 2.

| Tính năng | Giai đoạn | Ghi chú |
| --- | --- | --- |
| Import PDF Reading → bản nháp → review → publish | MVP | PDF format Cambridge |
| Làm bài Reading, 2 chế độ Practice / Test | MVP | Autosave, tự nộp khi hết giờ |
| Chấm tự động, quy đổi band | MVP | Bảng band riêng Academic / General Training |
| Chấm Writing Task 2 bằng AI | MVP | Xây mới trong domain Assessment |
| Thống kê điểm yếu theo dạng câu | MVP | Dựa trên lịch sử làm bài |
| Gợi ý luyện theo điểm yếu | Sau MVP (M7) | SPEC US-51, ADR-0018 |
| Tự soạn đề bằng tay | Sau MVP (M8) | SPEC US-13, ADR-0019 |
| Listening, Writing Task 1, Speaking | Sau MVP | |

**Cố ý không làm:** fine-tune model, chia sẻ đề / chợ đề, flashcard và từ vựng kiểu app phổ thông, app mobile, thanh toán.

## 3. Nguyên tắc sản phẩm (đã chốt)

1. **Import luôn qua review trước khi publish.** Kết quả extract chỉ là bản nháp.
2. **Audio Listening upload riêng**, gắn vào từng Part sau khi import.
3. **Thư viện đề riêng của từng người học.** Không có tính năng chia sẻ (giảm rủi ro bản quyền).
4. **Cá nhân hoá dựa trên dữ liệu làm bài, không fine-tune.** Tài sản là lịch sử làm bài; ngân hàng đề chỉ là phương tiện.

## 4. Stack

| Thành phần | Lựa chọn | Ghi chú |
| --- | --- | --- |
| Backend | Laravel 13, PHP 8.3+ | API JSON thuần, không Blade/Inertia |
| Frontend | React 19 + TypeScript 6 + Vite 8 + Tailwind CSS v4 | SPA riêng trong `frontend/`, Node 24 (`.nvmrc`) |
| Database | MySQL 8.0 qua Docker Compose, port 3307 | Backend và frontend chạy native |
| Auth | Laravel Sanctum (SPA cookie) + Fortify headless | ADR-0010. Không mô hình hoá thành domain; `User` nằm ở `src/App/Models` |
| AI | Claude API qua `Http` facade, không SDK ngoài | Model cấu hình qua env |
| Queue | Laravel queue, driver `database` | Import PDF và chấm Writing chạy nền |
| Kiểm soát backend | Deptrac, Larastan (level max), PHPUnit, Pint | `scripts/check.sh` + GitHub Actions (`.github/workflows/ci.yml`) |
| Frontend libs | React Router 8, TanStack Query 5, Vitest + Testing Library | ADR-0013 |
| Kiểm soát frontend | ESLint 9 strict (type-checked, React Compiler rules, jsx-a11y), Prettier, `tsc` | Như trên |

## 5. Các lớp và chiều phụ thuộc

```
backend/src/
├── App/       HTTP: controller, form request, API resource, route, provider. Ghép domain với adapter.
├── Domain/    Nghiệp vụ. Mỗi thư mục con là một domain.
└── Support/   Adapter hạ tầng (AI, lưu file, PDF…). Implement interface do Domain khai báo.
```

| Lớp | Được phụ thuộc vào |
| --- | --- |
| `Domain\Shared` | Laravel / PHP |
| `Domain\<X>` (nội bộ) | `Shared`, `Contracts` + `Events` của domain khác |
| `Domain\<X>\Contracts`, `Domain\<X>\Events` | `Shared` (DTO và exception công khai nằm trong `Contracts/Data/`, `Contracts/Exceptions/`) |
| `Support` | `Domain` (để implement interface), `Shared` |
| `App` | `Domain`, `Support` |

Không có chiều ngược lại: Domain không bao giờ import `App` hay `Support`.

**Bề mặt công khai của một domain** = `Contracts/` (interface + DTO trả về) và `Events/`. Domain khác cần gọi một use case → domain chủ expose interface trong `Contracts/`, Action implement interface đó, binding đăng ký trong service provider của `App`.

### Namespace và autoload

- `App\` → `src/App/`, `Domain\` → `src/Domain/`, `Support\` → `src/Support/` (PSR-4 trong `composer.json`).
- Thư mục `app/` mặc định của Laravel được dời sang `src/App` bằng `$app->useAppPath(...)` trong `bootstrap/app.php`. Task M0-02 kiểm chứng cách này chạy với Laravel 13; nếu không ổn thì giữ `app/` cho bootstrap và ghi ADR.

## 6. Các domain

Import và LearnerProfile là phần lõi — hai lý do app tồn tại.

### Import
- **Trách nhiệm:** nhận PDF, lưu file, chạy extract bằng AI trên queue, theo dõi lỗi và retry, ra lệnh tạo bản nháp đề.
- **Model:** `ImportJob` (`Uploaded → Extracting → Succeeded | Failed`), `SourceDocument`.
- **Interface nội bộ:** `ExamExtractor::extract(ExtractionInput): ExtractionResult` — input là PDF đã cắt theo trang người học chọn; result gồm `ExtractedExam` + `AiUsage`.
- **Gọi ra ngoài:** `Exam\Contracts\CreatesExamDraft`.
- **Event:** `ExamPdfUploaded`, `ExtractionSucceeded`, `ExtractionFailed`.
- **Ghi lại:** token đã dùng, model, thời gian, lỗi (phục vụ kiểm soát chi phí và debug).

### Exam
- **Trách nhiệm:** ngân hàng đề — phiên bản, section, nhóm câu, câu hỏi, đáp án; vòng đời `Draft → Published`; sửa bản nháp trong màn review (nội dung lẫn cấu trúc: thêm / xoá nhóm và câu, số câu tự đánh lại — ADR-0019); tạo đề trống để tự soạn (SPEC US-13); đổi tên, ẩn / hiện lại đề (ADR-0021).
- **Model:** `Exam`, `ExamVersion`, `Section`, `QuestionGroup`, `Question`.
- **Value object:** dùng `AnswerKey`, `WordLimit` của Shared (ADR-0017) — cùng luật so khớp với Practice.
- **Contracts:** `CreatesExamDraft` (Import dùng), `PublishedExamReader` (Practice dùng — trả DTO snapshot của một version đã publish, kèm đáp án), `PublishedPassageReader` (LearnerProfile dùng — passage của version publish mới nhất mỗi đề, kèm dạng từng câu, không có đáp án; ADR-0018).
- **Event:** `ExamDraftCreated`, `QuestionRevised`, `ListeningAudioAttached`, `ExamPublished`.
- **Invariant:** version đã publish không sửa được; sửa đề đã publish = clone sang version Draft mới.

### Practice
- **Trách nhiệm:** làm bài Reading (sau này Listening): bắt đầu, autosave, nộp, chấm, quy band.
- **Model:** `Attempt`, `AttemptAnswer`.
- **Domain service:** `ScoringPolicy` (strategy theo `QuestionType`), `BandConverter`.
- **Dùng:** `Exam\Contracts\PublishedExamReader`.
- **Event:** `AttemptStarted`, `AttemptSubmitted`, `AttemptScored` (mang kết quả theo từng câu: `question_type`, `is_correct`, thời gian).
- **Invariant:** Attempt trỏ tới `exam_version_id` đã publish. Chế độ Test: `deadline` do server tính lúc start; câu trả lời gửi sau deadline bị từ chối; quá deadline thì tự nộp (scheduled command + kiểm tra khi có request).

### Assessment
- **Trách nhiệm:** chấm Writing bằng AI theo 4 tiêu chí.
- **Model:** `WritingSubmission` (`Submitted → Grading → Graded | Failed`).
- **Interface nội bộ:** `EssayGrader::grade(EssayToGrade): GradingResult`.
- **Event:** `EssaySubmitted`, `EssayGraded`, `GradingFailed`.
- MVP: đề Writing Task 2 nhập tay (prompt text) khi nộp bài; liên kết với `ExamVersion` để sau.

### LearnerProfile
- **Trách nhiệm:** mức thành thạo theo dạng câu và tiêu chí Writing, xác định điểm yếu.
- **Model:** `LearnerProfile`, `QuestionTypeMastery`, `CriterionMastery`.
- **Nghe:** `Practice\Events\AttemptScored`, `Assessment\Events\EssayGraded`. Không ai gọi trực tiếp vào domain này để ghi.
- **Dùng:** `Exam\Contracts\PublishedPassageReader` để gợi ý passage theo điểm yếu (SPEC US-51, ADR-0018).
- **Event:** `QuestionTypeMasteryUpdated`, `WeaknessIdentified`.
- **Cách tính (ADR-0011):** tỉ lệ đúng trên 20 câu gần nhất của mỗi dạng; điểm yếu khi ≥ 8 mẫu và < 60%. Writing: trung bình band 5 bài gần nhất theo tiêu chí. Đặt sau interface `MasteryCalculator` để thay mô hình sau này.

### Shared
Value object, enum và base class dùng chung (M0-05): enum `QuestionType`, `Module`, `Skill`; value object `Band`; base `Exceptions\DomainException`; state machine `States\State` + `StateCast` + `InvalidStateTransition` (ADR-0015). DTO kế thừa thẳng `Spatie\LaravelData\Data`, không cần base riêng. Shared **không** chứa logic nghiệp vụ của một domain cụ thể; thêm vào Shared chỉ khi ít nhất hai domain cần.

## 7. Luồng nghiệp vụ chính

```
PDF ──▶ Import ──CreatesExamDraft──▶ Exam (Draft) ──review/sửa──▶ Exam (Published)
                                                                   │
                                          PublishedExamReader ◀────┘
                                                   │
Learner ──làm bài──▶ Practice ──AttemptScored──▶ LearnerProfile
Learner ──nộp bài──▶ Assessment ──EssayGraded──▶ LearnerProfile
```

**Import:**
1. `POST /imports` (file + khoảng trang đề + khoảng trang đáp án + module) → `StartImport` kiểm giới hạn (ADR-0012), lưu file, tạo `ImportJob(Uploaded)`, phát `ExamPdfUploaded`, dispatch `ExtractExamJob(importJobId)`.
2. Job chuyển `Extracting`, cắt các trang đã chọn, gọi `ExamExtractor`, validate output thành `ExtractedExam`, ghi token.
3. Thành công → gọi `CreatesExamDraft`, `Succeeded`, phát `ExtractionSucceeded`. Lỗi nghiệp vụ (output AI sai, bản nháp không hợp lệ, PDF hỏng) → `Failed` + `failure_code` + lý do, phát `ExtractionFailed`, không retry tự động. Lỗi tạm thời (mạng, timeout) → queue thử lại (3 lần, backoff 60 / 300 s), hết lượt → `Failed` (`extraction_error`). Người học có thể retry (`RetryImport`: `Failed → Extracting`, dispatch lại job).
4. Người học review và sửa bản nháp → `PublishExamVersion`.

**Practice:** `StartAttempt` → autosave `SaveAnswer` (debounce từ frontend) → `SubmitAttempt` → `ScoreAttempt` (đồng bộ, rẻ) → `AttemptScored`.

**Writing:** `SubmitEssay` → job `GradeEssayJob(submissionId)` → `EssayGrader` → `EssayGraded` hoặc `GradingFailed`.

Practice và Assessment chỉ báo kết quả cho LearnerProfile qua event, không gọi trực tiếp.

## 8. Mối quan tâm xuyên suốt

### AI
- Interface là nội bộ của domain dùng nó (`Domain\Import\Extraction\ExamExtractor`, `Domain\Assessment\Grading\EssayGrader`), không nằm trong `Contracts/`. Adapter ở `Support\Ai\`, binding trong provider của `App`.
- Adapter gọi Claude API qua `Http` facade (`Support\Ai\ClaudeClient`); model, effort, timeout, max tokens trong `config/ai.php` đọc từ env. Extract: PDF đã cắt gửi dạng document base64 (giới hạn request 32 MB, 600 trang), đầu ra ép bằng structured output (`output_config.format` JSON schema) rồi vẫn validate lại qua `ExtractedExam`; kiểm `stop_reason` (`refusal`, `max_tokens`) trước khi đọc. Bật server-side fallback (`fallbacks: "default"`) khi bộ lọc an toàn từ chối. Lỗi 429 / 5xx / 529 / mất kết nối → queue thử lại; 4xx khác → import `Failed` (`extraction_error`).
- Prompt là file trong `backend/resources/prompts/<domain>/<name>.md`, có version trong tên hoặc front-matter.
- Output AI: yêu cầu JSON theo schema → parse → validate (Laravel validator hoặc DTO validation) → DTO. Lỗi parse/validate là lỗi extract, không để lọt dữ liệu bẩn.
- PDF có thể gửi trực tiếp cho Claude dưới dạng document (Claude đọc được cả trang scan). Kiểm tra giới hạn trang và dung lượng hiện hành trong docs Anthropic ở task M2.
- Mock adapter trả dữ liệu cố định từ fixture; là binding mặc định trong `testing` và khi không có API key.

### Queue
- Driver `database` trên MySQL sẵn có, không Redis.
- Job chỉ mang ID, không mang model. Job idempotent: chạy lại không tạo dữ liệu trùng.
- Job gọi AI có `tries`, `backoff`, `timeout` rõ ràng; lỗi cuối cùng chuyển state sang `Failed`.

### Quyền sở hữu
- Mọi bảng dữ liệu người học có `learner_id` (FK `users.id`) từ ngày đầu.
- Query đọc luôn qua query builder có `ownedBy(LearnerId|int)`; controller dùng Policy.

### Event
- Event là class bất biến chỉ mang ID và scalar/DTO, không mang model.
- Event implement `ShouldDispatchAfterCommit` để listener không chạy khi transaction rollback.
- Listener chéo domain nên là `ShouldQueue` nếu không cần kết quả ngay.

### Lưu file
- PDF lưu trên disk `local` private (`storage/app/private/imports/{learner_id}/…`). Không bao giờ public.

### Xoá tài khoản
- `App\Actions\Account\DeleteAccount` gọi Action `Erase…Of` của từng domain trong một transaction rồi xoá `users`; file PDF xoá sau commit (ADR-0020).

## 9. Cấu trúc thư mục

```
project/
├── CLAUDE.md  SPEC.md  PLAN.md  PROGRESS.md
├── docker-compose.yml
├── scripts/check.sh
├── .claude/                     settings.json, hooks/
├── .github/workflows/ci.yml
├── docs/
│   ├── ARCHITECTURE.md  CONVENTIONS.md  GLOSSARY.md
│   └── adr/                     0001-….md, mỗi quyết định một file
├── backend/
│   ├── CLAUDE.md                rule riêng backend (tạo ở M0)
│   ├── deptrac.php  phpstan.neon  pint.json
│   ├── config/ai.php  config/import.php
│   ├── resources/prompts/
│   ├── src/
│   │   ├── App/
│   │   │   ├── Providers/
│   │   │   └── Learner/         Controllers, Requests, Resources, routes.php
│   │   ├── Domain/
│   │   │   ├── Shared/
│   │   │   ├── Import/
│   │   │   ├── Exam/
│   │   │   │   ├── Models/
│   │   │   │   ├── Actions/
│   │   │   │   ├── Data/            DTO
│   │   │   │   ├── States/
│   │   │   │   ├── QueryBuilders/
│   │   │   │   ├── ValueObjects/    kèm Casts/
│   │   │   │   ├── Enums/
│   │   │   │   ├── Events/          công khai
│   │   │   │   ├── Contracts/       công khai (kèm Data/, Exceptions/)
│   │   │   │   ├── Readers/         dịch vụ chỉ đọc, trả DTO: implement contract đọc (`EloquentPublishedExamReader`) hoặc phục vụ một màn hình (`MasteryOverviewReader`)
│   │   │   │   ├── Listeners/
│   │   │   │   ├── Jobs/
│   │   │   │   └── Exceptions/
│   │   │   ├── Practice/
│   │   │   ├── Assessment/
│   │   │   └── LearnerProfile/
│   │   └── Support/
│   │       └── Ai/              ClaudeClient, ClaudeExamExtractor, ClaudeEssayGrader, Mock*
│   ├── database/                migrations, factories (factory nằm cạnh domain nếu được, xem CONVENTIONS)
│   └── tests/
│       ├── Domain/<X>/          feature test cho Action, unit test cho VO / policy
│       ├── App/                 HTTP test
│       ├── Eval/                eval extract (không chạy trong CI mặc định)
│       └── Fixtures/            public/ (tự soạn, commit được) và private/ (đề thật, gitignore)
└── frontend/
    ├── CLAUDE.md
    └── src/
        ├── app/                 router, providers, layout
        ├── features/            imports/, exams/, practice/, writing/, profile/
        ├── shared/              api client, ui components, hooks, utils
        └── types/api/           type sinh từ DTO backend
```

## 10. Deptrac

Nguồn sự thật: [`backend/deptrac.php`](../backend/deptrac.php) (config PHP của Deptrac 4). Mỗi domain là hai layer: `<X>` (nội bộ) và `<X>Public` (`Contracts/` + `Events/`). DTO mà Contracts trả về phải đặt trong `Contracts/` (hoặc là type của Shared).

| Layer | Được phụ thuộc vào |
| --- | --- |
| `Shared` | — |
| `<X>Public` (mọi domain) | `Shared` |
| `Exam` | `Shared`, `ExamPublic` |
| `Import` | `Shared`, `ImportPublic`, `ExamPublic` |
| `Practice` | `Shared`, `PracticePublic`, `ExamPublic` |
| `Assessment` | `Shared`, `AssessmentPublic` |
| `LearnerProfile` | `Shared`, `LearnerProfilePublic`, `PracticePublic`, `AssessmentPublic`, `ExamPublic` (ADR-0018) |
| `Support` | `Shared`, `Import`, `ImportPublic`, `Assessment`, `AssessmentPublic` |
| `App` | tất cả |

Phụ thuộc vào Laravel/vendor không bị chặn (Deptrac báo "Uncovered"). Đã kiểm chứng ở M0-04: Practice → `Exam\Models` bị chặn, Domain → `App\` bị chặn, Practice → `Exam\Contracts` được phép.

## 11. Quyết định đã chốt (ADR)

Danh sách đầy đủ và nội dung: [`docs/adr/README.md`](adr/README.md). Tóm tắt:

0001 modular monolith · 0002 bản nháp trong Exam · 0003 version đã publish bất biến · 0004 Module Academic/GT · 0005 AnswerKey + ScoringPolicy · 0006 `learner_id` mọi nơi · 0007 Practice/Test · 0008 AI sau interface · 0009 queue database · 0010 Sanctum + Fortify · 0011 cách tính mastery · 0012 giới hạn import + chọn trang · 0013 stack frontend · 0014 tham chiếu chéo domain bằng ID · 0015 tự viết State machine · 0016 response API là Data + type TS sinh tự động · 0017 AnswerKey trong Shared · 0018 gợi ý luyện tập trong LearnerProfile · 0019 số câu suy từ vị trí trong bản nháp · 0020 xoá tài khoản · 0021 ẩn đề thay vì xoá.

## 12. Rủi ro

- **Chất lượng extract:** PDF scan, 2 cột, đáp án ở cuối sách. Giảm bằng bước review bắt buộc + bộ eval.
- **Bản quyền:** thư viện riêng, không chia sẻ; PDF thật không commit vào git.
- **Tương thích package (đã kiểm tra M0-03):** Sanctum, Fortify, Larastan, Deptrac, `spatie/laravel-data`, `spatie/laravel-typescript-transformer` chạy trên Laravel 13 + PHP 8.3. `spatie/laravel-model-states` cần PHP 8.4 → tự viết State (ADR-0015). Package mới về sau có thể đòi PHP 8.4; khi đó cân nhắc nâng PHP.
- **Khuynh hướng của AI:** Claude Code hay quay về Laravel truyền thống. Giữ bằng `CLAUDE.md`, Deptrac, và review từng dòng reference implementation (M1).

## 13. Câu hỏi còn mở

- Writing Task 1: lấy ảnh biểu đồ từ PDF bằng cách nào? (Đề xuất: render trang bằng pdf.js ở frontend, người học khoanh vùng → crop thành ảnh. Để sau MVP.)
- Bảng quy đổi band Reading Academic / GT: lấy từ nguồn chính thức nào, ghi nguồn vào code (M3-05).
- Thông báo validation từ backend đang tiếng Anh; cân nhắc bản địa hoá tiếng Việt (lang `vi`) thay vì map ở frontend.
