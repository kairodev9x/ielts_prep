# PROGRESS

Cập nhật cuối mỗi phiên. Mới nhất ở trên.

## Trạng thái hiện tại

- **Milestone:** M2 — Import Reading
- **Task tiếp theo:** M2-05 `ClaudeClient` + `ClaudeExamExtractor`
- **Đang vướng:** —

## Nhật ký

### 2026-10-22 (phiên 8 — M2)
- Xong M2-01: bảng `import_jobs` (tên đề, module, `state`, khoảng trang đề / đáp án, `exam_version_id` chỉ index — ADR-0014, `failure_reason`, `ai_model`, `input_tokens`, `output_tokens`) và `source_documents` (1-1 với import, disk / path / tên gốc / size / số trang / sha256). State `ImportJobState`: `Uploaded → Extracting → Succeeded | Failed`, `Failed → Extracting`. VO `Import\ValueObjects\PageRange` (+ `PageRangeCast` lưu hai cột `<prefix>_from/_to`), `ImportJob::selectedPageCount()`. Factory có `withSourceDocument()`, `extracting()`, `succeeded()`, `failed()`. 30 test mới. Migrate dev DB OK. Thêm `PageRange` vào GLOSSARY.
- Xong M2-04: `RunExtraction` (khoá dòng, `Uploaded → Extracting`; cắt trang đã chọn bằng `PdfPages` ra file tạm, gọi `ExamExtractor`, `toDraft()` → `CreatesExamDraft`, `Succeeded` + token + `ExtractionSucceeded`). Lỗi nghiệp vụ → `RecordExtractionFailure` (`Failed`, `failure_code`, `ExtractionFailed`); lỗi khác ném lại cho queue. Idempotent: đã xong / đã lỗi → bỏ qua; `Extracting` → chạy tiếp. `RetryImport` (chỉ `Failed`, về `Extracting`, dispatch lại). `ExtractExamJob`: queue `ai`, tries 3, backoff 60 / 300, timeout 600, `failed()` → `extraction_error`. Model `ImportJob`: `startExtraction()`, `markAsSucceeded()`, `markAsFailed()`. Migration thêm `failure_code` (enum `ImportFailure`). Test end-to-end `ImportToDraftTest`: StartImport → job (sync) → qpdf thật → mock → Draft 40 câu. 19 test mới; thử bỏ bắt `InvalidExamDraft` / bỏ kiểm state khi nhận job → đúng test đỏ.
- Quyết định: `failure_code` (mã cho SPA dịch thành lời dễ hiểu — SPEC US-11 AC3) tách khỏi `failure_reason` (chi tiết kỹ thuật). Event `ExtractionFailed` mang mã dạng chuỗi (event công khai chỉ dùng scalar / Shared — Deptrac bắt).
- Quyết định: `retry_after` của queue database mặc định 660 s (> timeout 600 s của job), tránh hai worker cùng chạy một lượt extract.
- Xong M2-03: `Import\Extraction\ExamExtractor::extract(ExtractionInput): ExtractionResult` (input = PDF đã cắt + số trang đề / đáp án; result = `ExtractedExam` + `AiUsage`). `ExtractedExam::fromAiResponse()` validate toàn bộ JSON (key snake_case, `MapInputName(SnakeCaseMapper)`), số câu không trùng; lỗi → `InvalidAiResponse` (danh sách lỗi trong `details`). `toDraft()` map sang `ExamDraftData` (Skill Reading). `Support\Ai\MockExamExtractor` đọc `resources/fixtures/ai/extract-reading.json` (đề 40 câu tự soạn, publish được) qua cùng bước validate; binding mặc định cho mọi môi trường tới M2-05. 20 test mới.
- Sự cố: `ExtractedExam::from()` đệ quy vô hạn — laravel-data coi `fromAiResponse(array)` là magic creation method. Sửa bằng `factory()->withoutMagicalCreation()`, đổi `OptionResource::fromStored` → `listFromStored`, ghi bẫy vào CONVENTIONS.
- Xong M2-02 (qpdf 11.9.0 người dùng đã cài): người dùng chọn **qpdf**. Interface `Domain\Import\Pdf\PdfPages` (`count`, `extract`), adapter `Support\Pdf\QpdfPdfPages` (qua `Process`; mã thoát 3 = cảnh báo vẫn thành công; 127 = thiếu binary → `RuntimeException`, không đổ cho file người học). Action `StartImport`: kiểm tiêu đề, ≤ 50 MB, ≤ 40 trang, không chồng trang đề / đáp án, khoảng trang nằm trong file (`InvalidImport` có `details`), lưu file `imports/{learnerId}/{uuid7}.pdf` trên disk private, tạo `ImportJob(Uploaded)` + `SourceDocument` (sha256, size, số trang), phát `ExamPdfUploaded`, dispatch `ExtractExamJob` (queue `ai`, after commit; `handle()` rỗng tới M2-04). Lỗi ghi DB → xoá file đã lưu. `config/import.php`, `.env.example` thêm `IMPORT_DISK`, `QPDF_BINARY`. Fixture tự tạo `tests/Fixtures/public/five-pages.pdf` (Ghostscript). Thêm testsuite `Support` (trước đó test ở `tests/Support` không chạy). CI cài qpdf.
- Quyết định: khoảng trang và số token nằm trên `ImportJob` (lựa chọn và kết quả của một lượt import); `SourceDocument` chỉ mô tả file. Token lưu của lần extract gần nhất.

### 2026-10-22 (phiên 7 — M1-09, sửa theo review)
- Người dùng chốt 4 điểm: (1) `AnswerKey`/`WordLimit` sang Shared, (2) guard ở model con, (3) timestamp immutable, (4) thêm endpoint tạo phiên bản mới.
- (1) ADR-0017: `AnswerKey`, `WordLimit`, `AnswerKeyCast` chuyển sang `Domain\Shared\ValueObjects` (test chuyển theo). `QuestionSnapshot` mang thẳng `AnswerKey` thay cho `acceptedAnswers` + `WordLimitSnapshot` (đã xoá). ADR-0005 ghi chú bị thay một phần.
- (4) `POST /api/exam-versions/{id}/new-version` (`CreateNewVersionController`): 201 + bản nháp mới, 200 + bản nháp có sẵn (`wasRecentlyCreated`), 409 khi nguồn là bản nháp, 403 người khác. 5 HTTP test.
- Xong M1-09: người dùng duyệt các thay đổi trên.
- (3) `Date::use(CarbonImmutable::class)` trong `AppServiceProvider`: timestamps, `now()` đều immutable; `@property` của model sửa theo. 3 test (`tests/App/ImmutableDatesTest`), đỏ hết khi bỏ dòng này. Toàn bộ test cũ vẫn xanh — không chỗ nào dựa vào sửa ngày tại chỗ.
- (2) Trait `Exam\Models\Concerns\GuardsPublishedVersion` trên `Section`, `QuestionGroup`, `Question`: `saving` / `deleting` kiểm version chứa bản ghi (cả cha cũ khi bị chuyển) qua `ExamVersionQueryBuilder::containingSections()` / `containingQuestionGroups()` + `ExamVersion::ensureAllDraft()`. Factory `published()` chuyển sang `afterCreating` (publish sau khi có nội dung). 21 test mới (10 cách thay đổi × published / draft + chuyển câu vào version đã publish); thử bỏ kiểm cha cũ / bỏ guard xoá → đúng case đỏ.

### 2026-10-22 (phiên 6)
- Push lần đầu lên `origin/main` (key cá nhân đã thêm vào GitHub, `ssh -T` → `yukihirakirito`).
- CI #1: backend xanh; frontend đỏ ở test AC3 (`authFlow.test.tsx`) — về `/` nhưng mất `?tab=review`. Không tái hiện ở máy local; nguyên nhân là race thật: sau login, cache có learner → `RequireGuest` render `<Navigate to="/">` (bỏ qua `?redirect=`) và unmount `LoginForm` trước khi callback `navigate(redirectTo)` của form chạy. Máy chậm (CI, người dùng thật) gặp được.
- Sửa: `RequireGuest` là nơi duy nhất điều hướng khỏi trang login/register, theo `safeRedirectPath(?redirect=)`; `LoginForm`/`RegisterForm` bỏ `navigate` và prop `redirectTo`. Thêm test tất định (learner đã đăng nhập mở `/login?redirect=...` → tới đúng trang) — đỏ trước khi sửa, xanh sau.
- Xong M0-08: CI #2 trên GitHub xanh cả backend và frontend (người dùng xác nhận).
- Xong M1-02: `Domain\Exam\ValueObjects\WordLimit` (`maxWords`, `allowsNumber`; `fromInstruction()` đọc "ONE WORD ONLY", "NO MORE THAN TWO WORDS AND/OR A NUMBER", "A NUMBER"…; `fits()`), `AnswerKey` (`accepted`, `?WordLimit`; `accepts()`), `ValueObjects\Casts\AnswerKeyCast`. `Question::answer_key` dùng cast mới; factory gắn `WordLimit::fromInstruction()` của nhóm. 85 case test mới (data provider); thử bỏ hạ chữ thường → 9 đỏ, bỏ miễn đếm số → 7 đỏ.
- Quyết định (đếm từ): tách theo khoảng trắng nên từ có gạch nối là 1 từ; "AND/OR A NUMBER" miễn đúng một số (`1,500`, `3.5`, `20th`, `25%`, `$300`, `1990s`), không có "A NUMBER" thì số tính như một từ.
- Quyết định (so khớp): chỉ bỏ qua hoa thường + khoảng trắng thừa (ADR-0005). Gạch nối, định dạng số, chính tả phải khớp một đáp án chấp nhận — biến thể (`1,500` / `1500`) liệt kê riêng. Constructor từ chối danh sách rỗng, đáp án trống, đáp án vượt giới hạn từ (bắt lỗi đáp án AI trích sai). Lưu dạng đã gọn khoảng trắng, giữ hoa thường để hiển thị.
- Xong M1-03: `ExamVersion::publish()` — đã publish → `ExamVersionAlreadyPublished`; chưa đủ 40 câu (`REQUIRED_QUESTION_COUNT`) hoặc còn câu thiếu đáp án → `ExamVersionNotPublishable` mang `questionCount`, `requiredQuestionCount`, `questionsWithoutAnswer` (mọi vấn đề cùng lúc, cho UI liệt kê theo SPEC US-12 AC5); hợp lệ → `Published`, `published_at`, lưu. `QuestionQueryBuilder::inVersion()` (subquery qua groups → sections). 10 test mới; thử bỏ từng điều kiện → test đỏ.
- Xong M1-04: `CreateExamDraft` implement `Contracts\CreatesExamDraft::execute(ExamDraftData): int` (id version nháp), binding ở `App\Providers\ExamServiceProvider`. DTO `ExamDraftData` → `SectionDraftData` → `QuestionGroupDraftData` → `QuestionDraftData` + `OptionData` ở `Contracts/Data/`. Tạo `Exam` + version 1 `Draft`, position theo thứ tự list, phát `ExamDraftCreated` (learnerId, examId, examVersionId) sau commit. 18 test mới (gồm tạo bản nháp 40 câu rồi publish được); thử bỏ kiểm trùng số câu / bỏ giới hạn từ → đỏ.
- Quyết định: giới hạn từ lấy từ instruction của nhóm (`WordLimit::fromInstruction`), không có trường riêng trong DTO — instruction là nguồn duy nhất. Câu không có đáp án → `answer_key` null (review đánh dấu). Bản nháp thiếu câu vẫn lưu được (publish chặn sau).
- Quyết định: `InvalidExamDraft` (tiêu đề trống, không có section, số câu < 1 hoặc trùng trong cả version, đáp án trống / vượt giới hạn từ) ở `Contracts/Exceptions/` để Import bắt được; kiểm tra hết trước khi mở transaction nên không ghi gì khi lỗi.
- Quyết định (câu hỏi mở từ M1-01): `options` giữ cột JSON `[{label, text}]` cast `array` trên model; ở biên dùng DTO `OptionData`. Không làm VO vì không có luật nghiệp vụ.
- Sửa tài liệu: bảng phụ thuộc ở ARCHITECTURE §5 nói Contracts dùng `Domain\<X>\Data` — lệch với §10 và `deptrac.php` (nguồn sự thật: DTO công khai nằm trong `Contracts/`). Đã sửa bảng cho khớp; thêm quy ước DTO công khai vào CONVENTIONS và backend/CLAUDE.md.
- Xong M1-08: `GET /api/exams` (thư viện: id, title, module, skill, `publishedVersionId` mới nhất, `draftVersionId`), `GET /api/exam-versions/{id}` (cả cây, kèm đáp án + `wordLimit` của nhóm), `POST /api/exam-versions/{id}/publish`, `PUT /api/sections/{id}`, `PUT /api/question-groups/{id}`, `PUT /api/questions/{id}`. Policy `LearnerOwnsRecord` (một policy cho 5 model, gắn ở route bằng `->can()`): người khác → 403. Lỗi nghiệp vụ render tập trung (`App\Http\Errors\DomainExceptionResponse`): `{error: {code, message, details}}`, 422 / 409 / 404. 39 HTTP test (401 / 403 / 404 / 409 / 422 / happy path).
- Quyết định (ADR-0016, đóng câu hỏi mở từ ADR-0013): response là Data object kế thừa `ApiResource` (bọc `{data}`, 200 cho POST sửa trạng thái); `LearnerResource` chuyển sang Data. Cài `spatie/laravel-typescript-transformer` 3.3 (dev) → `frontend/src/types/api/generated.ts`, commit; `types/api/learner.ts` re-export type sinh ra. Bước "backend: api types" trong `check.sh` + CI sinh lại và so sánh. Kéo theo: hạ `jetbrains/phpstorm-stubs` 2026.2 → 2025.3 (chỉ Deptrac dùng, chấp nhận bản này).
- Quyết định: sửa bản nháp dùng `PUT` (gửi đủ các field sửa được, thay toàn bộ). `DomainException::details()` (Shared) cho dữ liệu có cấu trúc (`questionsWithoutAnswer`, `questionNumbers`). State ra API qua enum `ExamVersionStatus` (TS: `'draft' | 'published'`).
- Xong M1-07: `Contracts\PublishedExamReader::read(learnerId, examVersionId): ExamVersionSnapshot` (cây `SectionSnapshot` → `QuestionGroupSnapshot` → `QuestionSnapshot` + `WordLimitSnapshot`, `OptionData`), implement `Readers\EloquentPublishedExamReader`, binding ở `ExamServiceProvider`. Draft / của người khác / không tồn tại → `Contracts\Exceptions\PublishedExamNotFound`. Dữ liệu hỏng (version publish thiếu `published_at`, câu thiếu đáp án) → `LogicException`. 9 test mới, gồm: version cũ đọc ra y như lúc publish dù đã có version mới; thử bỏ lọc `published()` / `ownedBy()` → đúng test đỏ.
- Quyết định: `QuestionSnapshot` (tên theo ADR-0005) mang luôn `questionType` của nhóm để Practice chọn ScoringPolicy theo từng câu, và id của section / nhóm / câu để Practice lưu câu trả lời theo ID (ADR-0014).
- Quyết định: contract đọc dùng method `read()` và implement ở thư mục mới `Readers/` (không phải Action vì không phải use case ghi); đã ghi vào CONVENTIONS và cây thư mục ARCHITECTURE.
- Xong M1-06: `PublishExamVersion` (ownedBy + `lockForUpdate`, gọi `publish()`, phát `ExamPublished` sau commit), `CreateNewVersionFromPublished` (clone section / nhóm / câu bằng `replicate()` sang version Draft số kế tiếp — `Exam::nextVersionNumber()`), `ExamVersionQueryBuilder::draft()` / `published()`. Test xong-khi: sửa passage, nhóm, câu ở bản mới → nội dung bản đã publish giống hệt trước (so toàn bộ cây). 11 test mới; thử gắn câu bản sao vào nhóm gốc → 5 test đỏ. Đổi tên test luật publish thành `ExamVersionPublishRulesTest` (tránh trùng tên với test Action).
- Quyết định: mỗi đề tối đa một bản nháp — gọi tạo version mới khi đã có Draft thì trả về Draft đó (bấm hai lần không sinh hai bản). Khoá dòng `exams` để hai request song song không cùng tạo. Nguồn phải là version đã publish (`ExamVersionNotPublished`). Không phát event cho version mới (chưa có ai cần nghe).
- Xong M1-05: `RevisePassage` (title, passage), `ReviseQuestionGroup` (dạng câu, instruction, options nhóm), `ReviseQuestion` (prompt, options, đáp án; phát `QuestionRevised`), DTO ở `Exam/Data/`. Mỗi Action: tìm qua `ownedBy()` (người khác → `ModelNotFoundException`), khoá dòng version (`lockForUpdate`) rồi `ExamVersion::ensureIsDraft()`. Guard ở model theo ADR-0003: `ExamVersion` đã publish không update được. Gom map options vào `OptionData::listToArray()`. 21 test mới; thử bỏ `ensureIsDraft` / `ownedBy` / guard model → đúng test đỏ.
- Quyết định: sửa giới hạn từ = sửa instruction (nguồn duy nhất từ M1-04). `ReviseQuestionGroup` dựng lại `AnswerKey` của mọi câu theo giới hạn mới; câu nào không vừa → `InvalidAnswerKey` (mang `questionNumbers` cho UI), không lưu gì. Muốn giới hạn ngắn hơn thì sửa đáp án trước.
- Quyết định: chỉ `ReviseQuestion` phát event (`QuestionRevised` theo glossary); sửa passage / nhóm chưa có ai cần nghe nên chưa thêm event.
- Quyết định: `publish()` tự lưu (đúng ví dụ Action trong CONVENTIONS: Action chỉ bọc transaction + phát `ExamPublished` ở M1-06). Publish lần hai ném exception nghiệp vụ riêng thay vì `InvalidStateTransition` chung, để App map 409 có thông điệp rõ.
- Sửa `Shared\States\State::transitionTo()`: generic `@template T` trả về đúng state đích — trước đó trả `State` nên không gán lại được vào `$model->state` (cách dùng chính docblock hướng dẫn); Larastan bắt khi có lần chuyển state đầu tiên trong `src/`.
- Quyết định: JSON `answer_key` = `{"accepted": [...], "word_limit": {"max_words", "allows_number"}|null}`. Cast chỉ nhận `AnswerKey|null`, khai báo `CastsAttributes<AnswerKey, mixed>` vì `set()` nhận giá trị chưa kiểm kiểu (fill, factory).

### 2026-10-21 (phiên 5)
- Remote: `origin` → `yukihirakirito/ielts_prep`; `git config --local core.sshCommand "ssh -i ~/.ssh/id_ed25519_personal -o IdentitiesOnly=yes"` để push không bao giờ đi bằng key công ty. `ssh -T` với key cá nhân: `Permission denied (publickey)`.
- Xong M1-01: 5 migration (`exams`, `exam_versions`, `sections`, `question_groups`, `questions`), model `final` + `@property`, relationship trong domain (có `orderBy` theo `number`/`position`), 5 query builder với `ownedBy()`, 5 factory + `ExamVersion::factory()->withReadingTest()` (3 passage, 8 nhóm, 40 câu đánh số liên tục, đáp án hợp với dạng câu) và `->published()`. 14 test mới; thử bỏ điều kiện trong `ownedBy()` thì 6 test đỏ. Migrate dev DB OK.
- Quyết định: cả 5 bảng có `learner_id` (FK `users`) vì M1-05 sửa section / nhóm / câu theo ID riêng (ADR-0006 cho phép). FK `learner_id` không cascade (xoá tài khoản ngoài MVP).
- Quyết định: `ownedBy()` là trait `Domain\Shared\QueryBuilders\OwnedByLearner` (qualify cột để không mơ hồ khi join), domain sau dùng lại.
- Quyết định: state family `ExamVersionState` (`Draft`, `Published`) làm luôn ở M1-01 vì model cần cast cột `state` và factory cần `published()`; M1-03 làm luật publish (thiếu đáp án / câu → exception).
- Quyết định: `answer_key` và `options` là cột JSON, tạm cast `array` (`{accepted: [...]}`, `[{label, text}]`); M1-02 thay `answer_key` bằng cast `AnswerKey`. `options` ở cả nhóm (danh sách heading, "choose TWO") và câu (MC một đáp án) — kiểu dữ liệu chốt ở M1-04 khi viết `ExamDraftData`.
- Quyết định: số câu duy nhất trong cả version không ràng buộc được ở DB (questions không có `exam_version_id`); DB chỉ unique trong nhóm, `CreateExamDraft` (M1-04) kiểm phần còn lại.
- Sửa `Shared\States\State`: `transitions()` khai báo `class-string<State>` (kiểu `static` cũ không thể thoả ở family thật — Larastan báo khi có family đầu tiên trong `src/`); `fromName()` chỉ nhận state thuộc lớp được gọi. Thêm 1 test.
- Model dùng `newFactory()` thay `#[UseFactory]` (Larastan chỉ đọc `newFactory()`); ghi vào `backend/CLAUDE.md` và CONVENTIONS.

### 2026-10-21 (phiên 4)
- Người dùng cho phép làm tuần tự theo PLAN không cần hỏi, chỉ dừng khi có vấn đề; task xong thì tự commit. Đã ghi vào `CLAUDE.md`.
- Người dùng đã tạo `backend/.env`; `php artisan serve` + `/api/health` trả 200.
- Xong M0-03: 6/7 package dùng được trên Laravel 13 + PHP 8.3 (bảng chi tiết trong `backend/CLAUDE.md`). `spatie/laravel-model-states` bản hỗ trợ Laravel 13 cần PHP 8.4 → ADR-0015 tự viết State trong Shared (làm ở M0-05).
- Xong M0-04: Larastan 3.13 (level max), Deptrac 4.7.2, Pint (`laravel` + `declare_strict_types`), `scripts/check.sh` (chạy hết các bước, exit 1 nếu có bước đỏ). Đã chứng minh Deptrac + hook chặn Practice → `Exam\Models` và Domain → `App\`, cho phép Practice → `Exam\Contracts`.
- Xong M0-05: cài `spatie/laravel-data` 4.23; Shared có enum `QuestionType` (13 dạng), `Module`, `Skill`; VO `Band`; `DomainException`; State machine tự viết (`State`, `StateCast`, `InvalidStateTransition`, `UnknownState`). 31 test mới (Band, State, StateCast qua model thật); thử phá code thì 6 test đỏ.
- M0-08: viết `.github/workflows/ci.yml` (job backend với MySQL service port 3307, job frontend với Node theo `.nvmrc`), cùng các bước như `scripts/check.sh`. Mô phỏng từ `git archive` sạch: backend 44 test + Pint/Deptrac/Larastan xanh, frontend `npm ci` + 5 bước xanh. Chưa chạy trên GitHub (chờ remote).
- Xong M0-09: rà tài liệu — sửa bảng stack và câu hỏi mở trong ARCHITECTURE; các mục khác đã cập nhật dần theo từng task.
- Xong M0-07: SPA React 19 + TS 6 + Vite 8 + Tailwind v4 + React Router 8 + TanStack Query 5; ESLint 9 strict (type-checked, React Compiler rules, jsx-a11y strict) + Prettier; S-01/S-02 (đăng nhập, đăng ký), guard `RequireAuth`/`RequireGuest`, logout, S-00 tạm, 404, trang lỗi route. 42 test (client, validation, open-redirect, UI a11y, luồng auth theo AC US-01). Kiểm chứng thật qua Vite proxy + Laravel (register 201 → me 200 → logout 204 → me 401). `scripts/check.sh` thêm 5 bước frontend (format, lint, typecheck, test, build).
- Quyết định (ADR-0013): Tailwind v4 không shadcn; ESLint 9 (jsx-a11y chưa hỗ trợ 10), TS 6.0 (typescript-eslint < 6.1); không thêm react-hook-form/zod ở M0-07 — xem lại ở M2-09. Hook format chạy Prettier + ESLint với Node của `.nvmrc`.
- Còn mở: sinh type TS tự động (M1-08 — typescript-transformer không đọc được `JsonResource::toArray`); thông báo validation backend đang tiếng Anh (frontend tự validate tiếng Việt).
- Xong M0-06: Sanctum SPA + Fortify headless (register/login/logout dưới `/api`), `GET /api/me` (`App\Learner`), 12 test auth; kiểm chứng thêm bằng curl qua HTTP thật (chi tiết trong ADR-0010). Tổng 44 test xanh.
- Quyết định: bỏ phần Fortify ngoài MVP (reset/update password, profile, 2FA, passkeys) gồm cả migration; không dùng API token (`HasApiTokens`). Sửa `config/sanctum.php` để `SANCTUM_STATEFUL_DOMAINS` chỉ ghi đè khi là chuỗi (env "true"/"false" thành bool làm `explode` lỗi).
- Quyết định: cột trạng thái trong DB tên `state`; DTO kế thừa thẳng `Spatie\LaravelData\Data`, không có base DTO riêng.
- Quyết định: Deptrac dùng config PHP (`deptrac.php`, mặc định của v4) thay YAML; hook cập nhật theo.
- Quyết định: bỏ disk `public` và tắt `serve` của disk `local` trong `config/filesystems.php` — PDF không bao giờ truy cập được qua URL. (Cũng là cách sửa đúng lỗi PHPStan max ở dòng `rtrim(env('APP_URL'))` của skeleton, thay vì ép kiểu.)

### 2026-10-21 (phiên 3)
- Xong M0-00: PHP 8.3.6, Composer 2.10.3, Node 24.22.0 (mặc định nvm vẫn là Node 10).
- Xong M0-02: Laravel 13.38.0 trong `backend/`, code ở `src/App|Domain|Support` (`useAppPath`), khung thư mục 5 domain + Shared + `Support/Ai`, `GET /api/health`, test trên MySQL `ielts_prep_test`, migrate dev DB thành công (có bảng `jobs`).
- Quyết định: không mang `CLAUDE.md`/`AGENTS.md` của skeleton (yêu cầu cài `laravel/boost` + chạy script cài PHP qua curl) — nếu muốn dùng Laravel Boost thì hỏi người dùng như mọi package khác.
- Quyết định: bỏ `routes/web.php` (API-only); Sanctum/Fortify tự đăng ký route của chúng ở M0-06.
- Ghi chú: file skeleton chưa có `declare(strict_types=1)` — sẽ do cấu hình Pint ở M0-04 xử lý.

### 2026-10-21 (phiên 2)
- Xong M0-01: `git init` (nhánh `main`, chưa commit), `.gitignore`, `.editorconfig`, `docker-compose.yml` (project `ielts-prep`, MySQL 8.0.46, `127.0.0.1:3307`, utf8mb4), script init tạo `ielts_prep_test`. Đã kết nối từ host: thấy cả `ielts_prep` và `ielts_prep_test`.
- Quyết định: đặt `name: ielts-prep` trong compose để volume là `ielts-prep_mysql-data`, không phụ thuộc tên thư mục.

### 2026-10-21
- Xong: tài liệu nền — `CLAUDE.md` (gốc, `backend/`, `frontend/`), `SPEC.md`, `PLAN.md`, `docs/ARCHITECTURE.md`, `docs/CONVENTIONS.md`, `docs/GLOSSARY.md`, `docs/adr/0001`–`0014`.
- Xong: hook trong `.claude/settings.json` — Pint / ESLint sau khi sửa file, Deptrac sau khi sửa `backend/src`, chặn ghi `.env`. Đã test bằng payload giả; hook chặn `.env` đã chạy thật trong phiên.
- Quyết định: xây lại từ đầu, không có code cũ từ ielts-grader; domain Assessment viết mới.
- Quyết định: chốt ADR-0010 (Sanctum + Fortify), 0011 (mastery), 0012 (giới hạn import + chọn trang), 0013 (stack frontend), tên `ielts-prep` / DB `ielts_prep`.
- Quyết định: dùng `scripts/check.sh` thay `make check` (máy không có make).
- Còn mở: cách làm CSS frontend (trước M0-07); nguồn bảng quy đổi band (M3-05); công cụ cắt trang PDF (M2-02).

## Ghi chú (việc thấy cần làm nhưng ngoài phạm vi task)

- Đáp án Cambridge hay có phần tuỳ chọn trong ngoặc ("(the) ozone layer") và dấu "/" giữa các biến thể. `AnswerKey` không hiểu cú pháp này — import (M2) cần tách thành nhiều đáp án chấp nhận.
- Thư viện đề (SPEC US-20 AC1) còn thiếu số lần đã làm và band gần nhất — dữ liệu của Practice (M3), ghép ở App khi có.
- DB **dev** còn một user rác `kmurphy@example.com` (id 3) do Claude thử bằng tinker ở M1-08; lệnh xoá bị chặn — người dùng xoá tay nếu muốn: `php artisan tinker --execute 'App\Models\User::query()->whereKey(3)->delete();'`.
- Lỗi `InvalidAiResponse` không ghi token đã tốn (AI đã trả lời nhưng sai) — cân nhắc ở M2-05 khi có usage thật.
- `RunExtraction` đọc PDF bằng `Storage::path()` — chỉ chạy với disk local; đổi sang S3 phải tải file về trước.
- MySQL không giữ thứ tự key trong cột JSON (`options` đọc ra `{text, label}`). API Resource (M1-08) phải map key tường minh, không trả thẳng mảng.
- Đánh dấu "trường AI không chắc" (SPEC US-12 AC3, M2-09) cần chỗ lưu — chưa có cột; quyết định khi làm `ExtractedExam` (M2-03).
- `REQUIRED_QUESTION_COUNT = 40` đúng cho Reading và Listening; Writing (M5) không có 40 câu — luật publish phải phân theo `Skill` khi tới đó.
