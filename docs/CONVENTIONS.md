# Quy ước code

Áp dụng cho mọi code trong repo. Mục tiêu: code đọc như sách *Laravel Beyond CRUD*, không như tutorial CRUD. Khi phân vân, nhìn reference implementation của domain **Exam** (M1) và làm giống nó.

---

## 1. Backend — building block

### Action — một use case một class

- Tên là động từ + danh từ: `StartImport`, `PublishExamVersion`, `SubmitAttempt`.
- Một method public `execute()`, nhận DTO (hoặc vài ID có kiểu), trả về model hoặc DTO.
- Ghi dữ liệu → bọc trong `DB::transaction()`. Phát event bên trong transaction (event là `ShouldDispatchAfterCommit`).
- Phụ thuộc inject qua constructor. Action được gọi Action khác qua constructor injection, không `app()` / `resolve()`.
- Không đọc `request()`, `auth()`, `session()` trong Action. Người học hiện tại được truyền vào qua DTO.

```php
final class PublishExamVersion
{
    public function execute(PublishExamVersionData $data): ExamVersion
    {
        return DB::transaction(function () use ($data): ExamVersion {
            $version = ExamVersion::query()
                ->ownedBy($data->learnerId)
                ->findOrFail($data->examVersionId);

            $version->publish();

            event(new ExamPublished(examId: $version->exam_id, examVersionId: $version->id));

            return $version;
        });
    }
}
```

### Controller — mỏng

- Chỉ: authorize (Policy, gắn ở route bằng `->can()`) → validate (FormRequest) → tạo DTO → gọi Action → trả API Resource.
- Không query, không if/else nghiệp vụ. Mỗi use case HTTP một controller invokable, đặt tên theo việc nó làm (`RenameExamController` gọi `RenameExam`). Đọc danh sách: gọi một method có tên của QueryBuilder (`Exam::query()->libraryOf($id)`), không tự ghép điều kiện.
- Màn danh sách cần dữ liệu của hai domain (ví dụ S-20: đề của Exam + số lần làm của Practice): controller được lấy danh sách từ QueryBuilder rồi gọi một Reader của domain kia với các id, và ghép vào Resource. Chỉ ghép theo id, không lọc, không tính toán (`ListExamsController`; S-32 `ListAttemptsController` đặt tên attempt bằng `Exam\Readers\ExamVersionLabelReader`). Bộ lọc theo id của domain kia (lọc attempt theo đề) do FormRequest đổi thành id mà domain chủ biết (version id) trước khi dựng DTO.
- Route model binding + `->can('update', 'section')`: bản ghi của người học khác trả **404**, giống hệt bản ghi không tồn tại (policy `Response::denyAsNotFound()`, mọi 404 của API cùng một body `not_found` — SPEC §8, ADR-0006). Action vẫn lọc `ownedBy()` (lớp bảo vệ thứ hai).
- FormRequest dựng DTO domain bằng `toData()` (`XData::from([...$this->validated(), 'learnerId' => ...])`) — DTO domain không biết HTTP.

```php
final class ReviseQuestionController
{
    public function __invoke(#[CurrentUser] User $learner, ReviseQuestionRequest $request, Question $question, ReviseQuestion $action): QuestionResource
    {
        return QuestionResource::fromModel($action->execute($request->toData($learner->id, $question)));
    }
}
```

### Model — Eloquent trong domain

- Nằm ở `Domain/<X>/Models/`. Luôn `final`, có `@property` docblock hoặc type cho Larastan.
- Được chứa **behavior nghiệp vụ nhỏ, tên rõ nghĩa** (`publish()`, `markAsFailed(string $reason)`, `isExpired(CarbonImmutable $now)`).
- **Không:** query phức tạp, gọi HTTP/AI, dispatch job, đọc config nghiệp vụ.
- Không dùng `$guarded = []`. Khai báo `$fillable` hoặc set thuộc tính tường minh.
- `casts()` cho enum, value object, state, datetime (`immutable_datetime`). Mọi ngày giờ là `CarbonImmutable` (`Date::use()` trong `AppServiceProvider`, kể cả `created_at`/`updated_at` và `now()`); `@property` khai báo `CarbonImmutable`.
- Relationship chỉ trong cùng domain. Chéo domain chỉ lưu ID (`exam_version_id`), không `belongsTo`.

### QueryBuilder — mọi query phức tạp

- Mỗi model có query builder riêng ở `Domain/<X>/QueryBuilders/` (`final class ExamVersionQueryBuilder extends Builder`, `@extends Builder<ExamVersion>`), gắn bằng attribute `#[UseEloquentBuilder]` trên model.
- Không dùng local scope `scopeX`.
- Method trả về `static` để chain: `->ownedBy($learnerId)->published()->latestFirst()`.
- Bắt buộc có `ownedBy()` cho mọi model có `learner_id`: `use OwnedByLearner;` (trait trong `Domain\Shared\QueryBuilders`, lọc theo cột đã qualify).

### State — vòng đời

- Mọi cột status đi qua State class kế thừa base tự viết `Domain\Shared\States\State` (ADR-0015).
- Mỗi vòng đời là một họ state: class `abstract` (ví dụ `ExamVersionState`) khai báo `transitions()` liệt kê **mọi** state (state cuối map tới `[]`); mỗi state là class `final` rỗng trong `States/`. Tên lưu DB là snake_case của tên class.
- Model cast: `'state' => ExamVersionState::class`. Đổi state: `$model->state = $model->state->transitionTo(Published::class)`; chuyển không hợp lệ ném `InvalidStateTransition`.
- Cột trong DB tên là `state` (không phải `status`), kiểu string.
- **Không** `if ($model->status === 'draft')`. Dùng `$model->state->canTransitionTo(...)`, `$model->state instanceof Draft`, hoặc method trên State.

### Value object — bất biến, tự validate

- `final readonly class`, constructor validate và ném `InvalidArgumentException` hoặc exception domain.
- Có `equals()` khi cần so sánh. Không setter.
- Lưu vào DB qua custom cast ở `ValueObjects/Casts/`. `set()` nhận giá trị chưa kiểm kiểu (fill, factory) → khai báo `CastsAttributes<VO, mixed>` và tự kiểm tra, ném `InvalidArgumentException` nếu không phải VO.
- VO lưu dạng JSON có `toArray()` / `fromArray()` (kiểm cấu trúc, ném `InvalidArgumentException`) và `jsonSerialize()`.
- Ví dụ: `Band` (0–9, bước 0.5), `AnswerKey`, `WordLimit`, `RawScore`.

### DTO

- Dùng `spatie/laravel-data` (đã kiểm tra hỗ trợ Laravel 13 ở M0-03).
- Mọi dữ liệu **vào** Action và **ra** qua Contracts có kiểu. Không truyền `array $data` tự do.
- Named constructor cho nguồn dữ liệu: `fromRequest()`, `fromModel()`, `fromAiResponse()`.
- **Bẫy laravel-data:** mọi method static `from…()` của class Data là "magic creation" — `XData::from($payload)` tự gọi method `from…` nhận đúng kiểu payload. Trong chính method đó không gọi `self::from()` (đệ quy vô hạn); dùng `self::factory()->withoutMagicalCreation()->from(...)`. Helper không tạo `self` thì đừng đặt tên bắt đầu bằng `from` (`OptionResource::listFromStored()`).
- DTO từ AI (`ExtractedExam`, `GradingResult`) validate đầy đủ trong `fromAiResponse()`; dữ liệu sai → ném `InvalidAiResponse`.
- DTO nội bộ ở `Domain/<X>/Data/`; DTO mà domain khác tạo hoặc nhận qua Contracts ở `Domain/<X>/Contracts/Data/` (Deptrac chỉ cho domain khác thấy `Contracts/`). DTO công khai chỉ dùng type của `Shared` (enum, VO dùng chung) và DTO công khai khác.
- `final class XData extends Data`, constructor promotion `public readonly`. Mảng DTO lồng nhau khai báo bằng `@param list<YData>` trên constructor — `XData::from([...])` dựng được cả cây (đã kiểm chứng với `ExamDraftData`).
- Luật nghiệp vụ trên DTO (trùng số câu, đáp án sai giới hạn từ…) do Action kiểm tra trước khi ghi, ném exception domain; validate request do FormRequest.

### Enum

- Backed enum (`string`), giá trị snake_case, tên case PascalCase: `case TrueFalseNotGiven = 'true_false_not_given';`.
- Logic gắn với enum đặt trong method của enum (`label()`, `skill()`).

### Event và Listener

- Event: `final readonly class`, chỉ ID + scalar + DTO, tên quá khứ (`ExamPublished`). Implement `ShouldDispatchAfterCommit`.
- Listener chéo domain: tên `<Việc làm>On<Event>` (`UpdateMasteryOnAttemptScored`), đặt ở domain nghe, thường `ShouldQueue`.
- Đăng ký listener tường minh trong provider của `App` (không dựa vào auto-discovery xuyên `src/`).

### Job

- Chỉ mang ID: `new ExtractExamJob(importJobId: $job->id)`.
- `final`, khai báo `$tries`, `backoff()`, `$timeout`. Gọi Action để làm việc thật; Job không chứa logic.
- Idempotent: chạy lại an toàn (kiểm tra state trước khi làm).

### Exception

- Mỗi domain có exception riêng ở `Exceptions/`, kế thừa `Domain\Shared\Exceptions\DomainException`.
- Tên nói nghiệp vụ: `ExamVersionAlreadyPublished`, `AttemptDeadlinePassed`.
- `App` map exception domain → HTTP 409/422 tập trung trong `bootstrap/app.php`.

### Contracts — bề mặt công khai

- Interface + DTO mà domain khác được dùng. Tên là năng lực: `CreatesExamDraft`, `PublishedExamReader`.
- DTO trả qua Contracts không lộ model Eloquent.
- Exception mà bên gọi cần bắt (ví dụ `InvalidExamDraft`) đặt ở `Contracts/Exceptions/`.
- Contract cho use case ghi dữ liệu: method `execute()`, Action implement trực tiếp (`CreateExamDraft implements CreatesExamDraft`). Contract đọc dữ liệu (`…Reader`): method nói việc đọc (`read()`), implement ở `Readers/` (`EloquentPublishedExamReader`), trả DTO `…Snapshot` trong `Contracts/Data/`. Binding trong `App\Providers\<Domain>ServiceProvider` (`$bindings`).
- DTO công khai chỉ chứa VO của Shared (ví dụ `AnswerKey` trong `QuestionSnapshot`), không chứa VO nội bộ của domain.

### Readers — dịch vụ đọc

- `Domain/<X>/Readers/` chứa class chỉ đọc: query một hoặc nhiều bảng của domain, trả DTO, không ghi gì. Method `read(...)`.
- Hai loại: implement contract đọc cho domain khác (`EloquentPublishedExamReader`, `EloquentPublishedPassageReader`), và dịch vụ đọc nội bộ mà App gọi cho một màn hình (`MasteryOverviewReader`, `PracticeRecommendationReader`, `ExamAttemptSummaryReader`).
- Query đơn giản trên một bảng vẫn là method có tên của QueryBuilder; Reader dùng khi phải ghép nhiều query hoặc tính toán ra DTO.

---

## 2. Ranh giới domain (Deptrac kiểm tra)

- Domain chỉ dùng `Shared` + `Contracts/` + `Events/` của domain khác.
- Không model nội bộ, không relationship, không join chéo domain. Cần dữ liệu domain khác → qua Contracts.
- Domain không import `App\` hay `Support\`.
- AI chỉ gọi qua interface; output validate thành DTO trước khi vào domain.

---

## 3. Database

- Tên bảng: số nhiều snake_case theo glossary (`exam_versions`, `question_groups`, `attempt_answers`).
- Khoá chính `id` bigint; FK cùng domain dùng `foreignId()->constrained()`; ID chéo domain **không** khai báo FK constraint (chỉ index) để giữ domain tách được.
- Ngoại lệ: `learner_id` có FK tới `users`.
- Mọi bảng dữ liệu người học có `learner_id` + index.
- Migration không sửa sau khi đã merge; thay đổi = migration mới.
- Nội dung có cấu trúc lồng (câu trả lời được chấp nhận, options của câu hỏi) → cột JSON + cast sang value object.

---

## 4. HTTP API

- REST JSON, prefix `/api`. Route của người học trong `src/App/Learner/routes.php`.
- URL dạng kebab-case số nhiều: `/api/exam-versions/{id}/publish`.
- Response qua API Resource = Data object kế thừa `App\Http\Resources\ApiResource` (ADR-0016), `fromModel()`, key JSON camelCase, bọc `{"data": ...}`.
- Lỗi validation: chuẩn 422 của Laravel. Lỗi nghiệp vụ: `{ "error": { "code": "exam_version_already_published", "message": "...", "details": {...} } }` — `code` là tên exception dạng snake_case, `details` từ `DomainException::details()` (luôn là object). 422 khi người học sửa được dữ liệu, 409 khi trạng thái hiện tại không cho phép (bảng ở `App\Http\Errors\DomainExceptionResponse`).
- Authorization qua Policy; không kiểm tra quyền trong Action.
- Type TypeScript sinh từ Resource bằng `php artisan typescript:transform` vào `frontend/src/types/api/generated.ts` (ADR-0016), commit cùng thay đổi backend. Không viết tay type trùng. `scripts/check.sh` / CI đỏ nếu quên sinh lại.

---

## 5. AI và prompt

- Prompt: `backend/resources/prompts/<domain>/<name>.v<N>.md`. Đổi prompt đáng kể → tạo version mới, giữ bản cũ để so sánh eval.
- Prompt yêu cầu output JSON theo schema mô tả trong chính file prompt.
- Adapter log: model, prompt version, input/output tokens, thời gian. Không log nội dung PDF hay bài viết ở level info.
- Không gọi API thật trong test. Test của adapter Claude dùng `Http::fake()`.
- Eval extract: `php artisan eval:extraction` chạy trên `tests/Fixtures/private/`, in tỉ lệ đúng theo trường (câu hỏi, dạng câu, đáp án). Chạy mỗi khi đổi prompt hoặc model.

---

## 6. Test

- PHPUnit. Mỗi Action có feature test (database thật, `RefreshDatabase`) trong `tests/Domain/<X>/Actions/`.
- Unit test cho value object, `ScoringPolicy`, `BandConverter`, State transition.
- HTTP test cho mỗi endpoint: happy path + 404 (người học khác) + 422.
- Tên test mô tả hành vi: `test_publishing_an_already_published_version_throws()`. Không kèm mã SPEC/AC trong tên test, không đặt comment `// SPEC …` hay `// ADR …` đầu file test. AC nào được test nào phủ thì tra theo tên hành vi; cần ma trận truy vết thì ghi trong `SPEC.md`, không ghi trong code.
- Factory cho mọi model, có state factory cho trạng thái (`ExamVersion::factory()->published()`). Factory ở `database/factories/<Domain>/`; model khai báo `newFactory()` (Larastan không đọc `#[UseFactory]`). Factory của bảng con lấy `learner_id` từ cha để cả cây thuộc một người học. `ExamVersion::factory()->published()` publish sau khi tạo, nên gọi sau `withReadingTest()` (nội dung không thêm được vào version đã publish).
- Dùng `MockExamExtractor` / `MockEssayGrader` thay vì mock tay interface khi có thể.
- Thời gian: `$this->travelTo(...)` / `CarbonImmutable::setTestNow()`, không `sleep`.

---

## 7. Style PHP

- `declare(strict_types=1);` mọi file.
- Class `final` mặc định; `readonly` cho DTO, VO, event.
- Type đầy đủ cho param, return, property. Không `mixed` trừ khi bắt buộc.
- Pint (preset `laravel`, thụt lề 4 space — Pint không hỗ trợ tab) + Larastan level max cho cả `src` lẫn `tests`, không baseline. Trong test: payload lồng nhau đọc / sửa bằng `Arr::get` / `Arr::set` / `Arr::forget`; phần tử theo vị trí của collection lấy bằng `self::at($items, 1)` (`tests/TestCase.php`) thay vì `$items[1]`.
- Không helper toàn cục mới.
- Domain không dùng facade cho **I/O hạ tầng** (file, cache / lock, queue, HTTP, config): inject contract của Laravel (`Illuminate\Contracts\Filesystem\Factory`, `Illuminate\Contracts\Cache\Factory`…) hoặc đặt sau interface của domain (`PdfPages`). Giá trị cấu hình đi vào qua constructor, được bind trong service provider của App — Domain không biết tên key config.
  - Được dùng: `DB` (transaction), `Event` / `event()`, `Validator` (kiểm dữ liệu, không đụng hạ tầng), Carbon.
  - Lý do: ADR-0001 đã chấp nhận Domain phụ thuộc Laravel, nên luật này không nhằm tách framework mà để **phụ thuộc hạ tầng hiện rõ trên constructor**: đọc là biết Action đụng ổ đĩa hay cache, đổi hạ tầng (local → S3) không phải sửa nghiệp vụ.
### 7.1 Comment, docblock và trình bày

Mục tiêu: code đọc như do một Laravel developer giỏi viết tay. Mẫu tham chiếu: `spatie/laravel-data`, `laravel/pulse`, [guideline của Spatie](https://spatie.be/guidelines/laravel). Truy vết yêu cầu nằm ở SPEC, PROGRESS và commit, không nằm trong code.

- **Không mã truy vết trong code, comment và tên test:** không `SPEC`, `US-xx`, `ACn`, `S-xx`, mã task `M1-09`, `CONVENTIONS §…`, `ARCHITECTURE §…`. `scripts/check.sh` báo đỏ.
- **ADR:** chỉ nhắc khi code trông như sai nếu người đọc không biết quyết định (ví dụ chặn sửa version đã publish), một lần, ở nơi quyết định được thực thi. Không gắn `(ADR-xxxx)` vào cuối câu cho có.
- **Comment giải thích *vì sao*, không lặp lại *cái gì*.** Thà không có comment còn hơn comment kể lại tên method.
- **Docblock class:** mặc định không có. Chỉ viết khi tên class và namespace chưa đủ nói vai trò, tối đa 2 dòng. Controller, FormRequest, Resource, Data, Event, Exception thường không cần.
- **Docblock method:** chỉ khi (a) cần kiểu mà PHP không diễn đạt được cho Larastan (`list<X>`, `array<int, Y>`, `@template`), hoặc (b) có điều chữ ký không nói được. Một dòng khi được. Không `@param` lặp lại kiểu hay tên.
- **`@throws`:** chỉ cho exception mà bên gọi được kỳ vọng bắt (exception trong `Contracts/Exceptions`, exception mà Action khác bắt để rẽ nhánh). Exception domain chỉ được App render tập trung thì không cần.
- **Backend không mô tả UI:** không nhãn nút ("Đổi tên", "Tiếp tục"), không "màn hình tải lại danh sách", không liệt kê HTTP status trong docblock (status đọc được trong code).
- **Văn comment:** câu tiếng Anh bình thường, một ý. Tránh câu nén kiểu `X: Y; Z (ref)`. Không chép một comment sang file khác: hai Action cùng cơ chế thì giải thích ở một nơi hoặc viết lại theo ngữ cảnh từng file.
- **Trình bày:**
  - Dòng ≤ 120 ký tự trong `backend/src` (`scripts/check.sh` kiểm tra).
  - Chữ ký method quá 120 ký tự: mỗi tham số một dòng, có dấu phẩy cuối (Pint giữ khi đã xuống dòng).
  - Chain từ 3 lời gọi: mỗi lời gọi một dòng. Không lồng quá 2 lời gọi trong một biểu thức: đặt biến trung gian có tên. Không nén logic vào một dòng để controller "trông mỏng".
  - Ternary dài: mỗi nhánh một dòng.
- **Bất biến phòng thủ:** khi Larastan đòi xử lý null mà nghiệp vụ bảo đảm có giá trị (attempt đã chấm thì có điểm), kiểm **một lần** ở model hoặc VO, không rải `?? throw new LogicException(...)` trong Resource. Không thêm guard cho lỗi lập trình trên method nội bộ.

---

## 8. Frontend

Chi tiết đầy đủ (cấu trúc thư mục, quy tắc component, a11y, test, lỗi hay mắc): [`frontend/CLAUDE.md`](../frontend/CLAUDE.md). Stack và phiên bản: ADR-0013. Tóm tắt:

- React 19 function component + hook; TypeScript strict (+ `noUncheckedIndexedAccess`); Tailwind CSS v4 với token ngữ nghĩa.
- Tổ chức theo feature: `src/features/<feature>/{api,components,pages}`; dùng chung ở `src/shared/{api,ui,hooks,lib}`; khung app ở `src/app/`.
- Page mỏng, component một trách nhiệm, UI primitive dùng chung có variant/size và a11y đầy đủ.
- Server state qua TanStack Query; không lưu dữ liệu server vào `useState`/context.
- API client một chỗ (`src/shared/api/client.ts`, cookie Sanctum + XSRF); response được kiểm tra runtime trước khi dùng.
- Component: PascalCase file `.tsx`, named export; hook: `useX.ts`; import bằng `@/…`.
- Không `any`, không API deprecated, không tắt rule ESLint thiếu lý do. Prettier định dạng, thụt lề bằng tab (`useTabs`).
- Màn làm bài: autosave debounce (~1s) + lưu khi rời trang; timer hiển thị theo `deadline` từ server.
- Test: Vitest + Testing Library — unit cho logic thuần, hành vi + a11y cho UI dùng chung, luồng tích hợp theo AC của SPEC.

---

## 9. Git

- Commit thẳng lên `main`; `main` luôn xanh. Dự án một người, không dùng nhánh tính năng.
- Commit: Conventional Commits tiếng Anh, thể mệnh lệnh. Subject ngắn, nên ≤ 50 ký tự, tối đa 72; scope tuỳ chọn, dùng khi thay đổi nằm trong một domain: `feat(practice): attempt history screen`.
- Body 1–3 dòng khi *vì sao* không hiển nhiên (trade-off, nguyên nhân gốc của bug). Subject đã đủ thì không cần body.
- `PLAN.md` / `PROGRESS.md` cập nhật trong commit `docs:` riêng (có thể gộp nhiều task), không trộn vào commit `feat:` / `fix:` / `refactor:`.
- Giữ trailer `Co-Authored-By` của Claude: dự án công khai việc dùng AI (README, mục "How this was built"). Không viết lại lịch sử đã push.
- Mỗi task một hoặc vài commit có nghĩa; không commit code đỏ test.
- Không commit `.env`, PDF thật, file sinh ra (`vendor/`, `node_modules/`, `dist/`).
