# PLAN

Milestone làm tuần tự. Mỗi task vừa một phiên Claude Code (thường ≤ ~10 file). Task ID dùng trong tên nhánh và `PROGRESS.md`.

**Xong một task khi:** tiêu chí "Xong khi" đạt, đúng các AC liên quan trong `SPEC.md`, có test, kiểm tra (Pint, Deptrac, Larastan, test, lint) xanh, `PROGRESS.md` đã cập nhật.

## Tiến độ (cập nhật 2026-10-30)

| Milestone | Trạng thái |
| --- | --- |
| M0–M6 (MVP: Reading import + làm bài, Writing Task 2, thống kê, trang chủ) | Xong, trừ phần cần API key bên dưới |
| M7 — Gợi ý luyện tập theo điểm yếu | Xong |
| M8 — Tự soạn đề bằng tay, rà soát kiến trúc | Xong |
| M10 — Tài khoản (thông tin, đổi / quên mật khẩu, xoá tài khoản) | Xong |
| M11 — Quản lý dữ liệu (đổi tên / ẩn đề, xoá import lỗi, tạm dừng Luyện tập) | Xong |
| M9 — Xem lại bài cũ (lịch sử làm bài, xem đề đã publish) | Xong |
| M12 — Code đọc như viết tay | Dừng sau M12-01 (chuyển sang Go) |

- **2026-12-08: người dùng quyết viết lại backend bằng Go ở repo mới (PostgreSQL), giữ frontend React và hợp đồng API.** Repo này đóng băng làm bản tham chiếu, tag `laravel-final`. Mọi task còn mở bên dưới không làm ở repo này nữa; phần còn giá trị (chạy AI thật, eval, dọn frontend, Listening) chuyển sang PLAN của repo Go.
- **Hoãn, chờ API key:** chạy thật M2-05 (PDF thật) và M5-04 (chấm Writing thật), M2-06 eval, ảnh chụp README. Quyết "trường AI không chắc" (US-12 AC3) làm cùng M2-05.
- Kiểm tra lần cuối: 760 test backend, 291 test frontend, `scripts/check.sh` xanh. Chi tiết từng task ở `PROGRESS.md`.

---

## M0 — Chuẩn bị và hàng rào kiến trúc

Mục tiêu: repo chạy được, CI bắt được vi phạm kiến trúc **trước** feature đầu tiên.

- [x] **Tài liệu nền.** `CLAUDE.md` (gốc, backend, frontend), `SPEC.md`, `PLAN.md`, `PROGRESS.md`, `docs/ARCHITECTURE.md`, `docs/CONVENTIONS.md`, `docs/GLOSSARY.md`, ADR 0001–0014, hook trong `.claude/`.
- [x] **M0-00 Môi trường (người dùng tự làm).** Cài PHP 8.3+ (mbstring, xml, curl, mysql, zip, bcmath, intl), Composer 2, Node ≥ 20 LTS (`nvm install --lts`), kiểm tra Docker chạy được.
  Xong khi: `php -v`, `composer -V`, `node -v` (≥ 20), `docker compose version` đều chạy.
- [x] **M0-01 Repo + Docker.** `git init`, `.gitignore` (gồm `backend/tests/Fixtures/private/`), `.editorconfig`, `docker-compose.yml` MySQL 8.0 port 3307 (DB `ielts_prep` và `ielts_prep_test`).
  Xong khi: `docker compose up -d` lên, kết nối được từ host.
- [x] **M0-02 Scaffold Laravel 13** trong `backend/` (thư mục đã có `CLAUDE.md` → tạo project ở thư mục tạm rồi chuyển vào, giữ nguyên `CLAUDE.md`). Dời app path sang `src/App`, PSR-4 `App\`, `Domain\`, `Support\`. Cấu hình MySQL, queue `database`. Cập nhật mục Lệnh và "Laravel 13 — cần kiểm chứng" trong `backend/CLAUDE.md`.
  Xong khi: `php artisan about` chạy, route `/api/health` trả 200, test mặc định xanh.
- [x] **M0-03 Kiểm tra package.** Thử cài Sanctum, Fortify, Larastan, Deptrac, `spatie/laravel-data`, `spatie/laravel-model-states`, `spatie/typescript-transformer` trên Laravel 13.
  Xong khi: mỗi package có kết luận "dùng" hoặc "tự viết"; ADR liên quan (0008, 0010, 0013) được cập nhật nếu kết luận khác dự kiến.
- [x] **M0-04 Hàng rào chất lượng.** Pint, Larastan level max, Deptrac với layer theo `ARCHITECTURE.md` §10 (domain còn rỗng, chỉ thư mục + class placeholder trong Shared). `scripts/check.sh` chạy toàn bộ kiểm tra backend + frontend (bỏ qua phần chưa scaffold).
  Xong khi: `scripts/check.sh` xanh; thêm thử một import vi phạm thì Deptrac báo đỏ và hook báo lại (rồi xoá).
- [x] **M0-05 Shared kernel.** Cài `spatie/laravel-data`. `QuestionType`, `Module`, `Skill`, value object `Band`, base `DomainException`, State machine tự viết + `StateCast` (ADR-0015).
  Xong khi: unit test cho `Band` (biên 0, 9, bước 0.5, giá trị sai) và cho State (transition hợp lệ / không hợp lệ, cast lưu và đọc lại).
- [x] **M0-06 Auth.** Sanctum SPA + Fortify headless (register, login, logout, `GET /api/me`). CORS + stateful domain cho Vite dev server.
  Xong khi: HTTP test đăng ký/đăng nhập/đăng xuất; gọi `/api/me` khi chưa login trả 401.
- [x] **M0-07 Scaffold frontend.** Chốt cách làm CSS trước (ADR-0013). Vite + React 19 + TS strict, ESLint, Vitest, React Router, TanStack Query, API client có XSRF, Vite proxy `/api` `/sanctum`. Trang S-01, S-02, logout. Thư mục đã có `CLAUDE.md` → giữ nguyên.
  Xong khi: đăng nhập từ trình duyệt được, `npm run lint && npm run typecheck && npm run test` xanh.
- [x] **M0-08 CI.** GitHub Actions: job backend (MySQL service, Pint, Deptrac, Larastan, PHPUnit) và job frontend (lint, typecheck, test).
  Xong khi: push lên GitHub chạy xanh.
- [x] **M0-09 Rà lại tài liệu sau scaffold.** Đối chiếu `CLAUDE.md` (3 file), ARCHITECTURE, ADR với thực tế sau M0-02 → M0-08; sửa chỗ lệch (lệnh, đường dẫn, kết quả kiểm chứng Laravel 13).

## M1 — Reference implementation: domain Exam

Mục tiêu: một domain mẫu hoàn chỉnh. **Người dùng review từng dòng** trước khi sang M2; mọi domain sau copy cấu trúc này.

- [x] **M1-01 Schema + model.** Migration và model `Exam`, `ExamVersion`, `Section`, `QuestionGroup`, `Question` (có `learner_id`), factory, query builder với `ownedBy()`.
  Xong khi: factory tạo được một đề Reading đủ 3 passage, 40 câu.
- [x] **M1-02 Value object.** `AnswerKey`, `WordLimit` + cast. Quy tắc: không phân biệt hoa thường, trim, nhiều đáp án chấp nhận, kiểm số từ.
  Xong khi: unit test phủ các trường hợp biên (đáp án có số, có gạch nối, "ONE WORD AND/OR A NUMBER").
- [x] **M1-03 State `ExamVersion`.** `Draft → Published`; publish khi thiếu đáp án hoặc câu hỏi thì ném exception.
- [x] **M1-04 Action tạo bản nháp.** `CreateExamDraft` nhận DTO `ExamDraftData` (cấu trúc đề đầy đủ), implement `Contracts\CreatesExamDraft`. Phát `ExamDraftCreated`.
- [x] **M1-05 Action sửa bản nháp.** `ReviseQuestion`, `ReviseQuestionGroup`, `RevisePassage`; chỉ sửa được version Draft. Phát `QuestionRevised`.
- [x] **M1-06 Publish + version mới.** `PublishExamVersion`; `CreateNewVersionFromPublished` clone version đã publish thành Draft mới.
  Xong khi: test chứng minh version đã publish không đổi sau khi sửa bản mới.
- [x] **M1-07 `PublishedExamReader`.** Contract trả DTO snapshot của version đã publish (kèm đáp án) cho Practice.
- [x] **M1-08 HTTP API Exam.** Danh sách đề, chi tiết version, sửa bản nháp, publish. Policy chủ sở hữu.
  Xong khi: HTTP test có case người học khác truy cập trả 403/404.
- [x] **M1-09 Review reference implementation.** Người dùng review; sửa theo góp ý; cập nhật `CONVENTIONS.md` nếu có quy ước mới.

## M2 — Import Reading

- [x] **M2-01 Model `ImportJob` + `SourceDocument`**, state `Uploaded → Extracting → Succeeded | Failed`, retry `Failed → Extracting`.
- [x] **M2-02 `StartImport`.** Upload PDF + khoảng trang đề / đáp án + module (validate mime, ≤ 50 MB, tổng ≤ 40 trang theo ADR-0012, giá trị trong `config/import.php`), lưu private, dispatch `ExtractExamJob`. Chọn công cụ cắt trang PDF (hỏi trước khi thêm package/binary).
- [x] **M2-03 Interface `ExamExtractor` + DTO `ExtractedExam`** (validate đầy đủ) + `MockExamExtractor` đọc fixture JSON.
- [x] **M2-04 `ExtractExamJob` + `RunExtraction`.** Gọi extractor → `CreatesExamDraft` → state + event. Lỗi → `Failed` có lý do. Action `RetryImport`.
  Xong khi: test end-to-end với Mock: upload → job → có ExamVersion Draft.
- [ ] **M2-05 `ClaudeClient` + `ClaudeExamExtractor`.** `config/ai.php`, gửi PDF dạng document, prompt `prompts/import/extract-reading.v1.md`, parse + validate JSON, ghi token. Kiểm tra giới hạn PDF hiện hành trong docs Anthropic.
  Xong khi: test với `Http::fake()`; chạy tay một PDF thật thành công.
- [ ] **M2-06 Eval extract.** Lệnh `eval:extraction`, fixture trong `tests/Fixtures/private/` (gồm file JSON đáp án chuẩn tự soạn), báo tỉ lệ đúng theo trường.
- [x] **M2-07 API Import.** Upload, danh sách, chi tiết trạng thái, retry.
- [x] **M2-08 Frontend upload + trạng thái (S-10, S-11).** Chọn file, xem thumbnail trang bằng pdf.js và chọn khoảng trang, danh sách import, polling trạng thái, token đã dùng, lỗi + nút retry.
- [x] **M2-09 Frontend review bản nháp (S-12).** Hiện passage bên trái, nhóm câu + đáp án bên phải; sửa câu, dạng câu, đáp án; đánh dấu chỗ AI không chắc chắn (nếu extractor trả về); nút publish.

## M3 — Practice Reading

- [x] **M3-01 Model `Attempt`, `AttemptAnswer`**, `AttemptMode`, state `InProgress → Submitted → Scored`.
- [x] **M3-02 `StartAttempt`.** Chỉ version đã publish; Practice = một section, Test = full đề + `deadline`.
- [x] **M3-03 `SaveAnswer`** (autosave, idempotent) — từ chối khi đã nộp hoặc quá deadline.
- [x] **M3-04 `ScoringPolicy` theo `QuestionType`** + unit test từng dạng.
- [x] **M3-05 `BandConverter`** Academic / GT, bảng có ghi nguồn.
- [x] **M3-06 `SubmitAttempt` + `ScoreAttempt`.** Phát `AttemptScored` mang kết quả từng câu.
- [x] **M3-07 Tự nộp khi hết giờ.** Scheduled command nộp các Attempt Test quá deadline; request trễ cũng kích hoạt nộp.
- [x] **M3-08 API Practice.**
- [x] **M3-09 Frontend màn làm bài.** Chia đôi passage / câu hỏi, input theo từng dạng câu, timer theo deadline server, autosave, cảnh báo rời trang.
- [x] **M3-10 Frontend kết quả.** Điểm thô, band, từng câu đúng/sai + đáp án chấp nhận.

## M4 — LearnerProfile

- [x] **M4-01 Model `LearnerProfile`, `QuestionTypeMastery`**, interface `MasteryCalculator` + bản tỉ lệ đúng N câu gần nhất (ADR-0011).
- [x] **M4-02 Listener `UpdateMasteryOnAttemptScored`** (queued, idempotent theo attempt). Phát `QuestionTypeMasteryUpdated`, `WeaknessIdentified`.
- [x] **M4-03 API thống kê:** mastery theo dạng câu, điểm yếu, lịch sử band Reading.
- [x] **M4-04 Frontend màn thống kê:** biểu đồ mastery theo dạng câu, danh sách điểm yếu, band theo thời gian.

## M5 — Writing Task 2

- [x] **M5-01 Model `WritingSubmission`**, state `Submitted → Grading → Graded | Failed`, value object `CriterionScore`.
- [x] **M5-02 Interface `EssayGrader` + DTO `GradingResult` + `MockEssayGrader`.**
- [x] **M5-03 `SubmitEssay` + `GradeEssayJob`**, retry khi `Failed`.
- [x] **M5-04 `ClaudeEssayGrader`** + prompt `prompts/assessment/grade-task2.v1.md` (band + nhận xét + lỗi cụ thể theo 4 tiêu chí).
- [x] **M5-05 Listener `UpdateMasteryOnEssayGraded`** → `CriterionMastery`.
- [x] **M5-06 API + frontend:** viết bài (đếm từ, timer tuỳ chọn), xem kết quả chấm, lịch sử.

## M6 — Hoàn thiện MVP

- [x] **M6-01** Trang chủ: đề gần đây, attempt dở dang, điểm yếu nổi bật.
- [x] **M6-02** Xử lý lỗi và trạng thái rỗng toàn app; loading skeleton.
- [x] **M6-03** README portfolio: ảnh chụp, sơ đồ kiến trúc, cách chạy, quyết định chính (link ADR).
- [x] **M6-04** Review bảo mật: quyền sở hữu mọi endpoint, upload file, rate limit endpoint gọi AI.

## M7 — Sau MVP: gợi ý luyện tập theo điểm yếu

- [x] **M7-01** Exam: contract `PublishedPassageCatalog` — passage của phiên bản publish mới nhất mỗi đề Reading, kèm id và dạng của từng câu; ADR-0018 cho LearnerProfile dùng `ExamPublic`.
- [x] **M7-02** LearnerProfile: `PracticeRecommendationReader` — dạng yếu × passage, xếp theo SPEC US-51 AC1–AC2, lần làm gần nhất từ `question_outcomes`.
- [x] **M7-03** API `GET /recommendations` (Resource + HTTP test + type TS sinh tự động).
- [x] **M7-04** Frontend: gợi ý trên S-50 và S-00, nút **Luyện passage này** (US-51 AC3–AC5).

## M8 — Sau MVP: tự soạn đề bằng tay

- [x] **M8-01** Tài liệu: SPEC US-13 + US-12 AC7–AC8, ADR-0019 (số câu suy từ vị trí, tự đánh lại), GLOSSARY.
- [x] **M8-02** Exam: `StartBlankExamDraft` (3 passage trống, dùng chung `CreateExamDraft`) + `POST /api/exams` + test.
- [x] **M8-03** Exam: đánh lại số câu theo vị trí, `AddQuestionGroup`, `AddQuestion`, luật tối đa 40 câu + test.
- [x] **M8-04** Exam: `RemoveQuestion`, `RemoveQuestionGroup` (đánh lại số câu, dồn vị trí nhóm) + test.
- [x] **M8-05** Exam: luật publish mới — passage / nhóm không có câu nào thì chặn (US-12 AC8) + test.
- [x] **M8-06** API: thêm / xoá nhóm và câu (trả lại cả version), policy, HTTP test, type TS sinh tự động.
- [x] **M8-07** Frontend: S-13 Soạn đề mới + nút ở thư viện (US-13 AC1–AC2).
- [x] **M8-08** Frontend: S-12 thêm / xoá nhóm và câu, xác nhận trước khi xoá, vấn đề publish mới (US-12 AC7–AC8).
- [x] **M8-09** Rà soát kiến trúc toàn hệ thống theo ARCHITECTURE / CONVENTIONS (ranh giới domain, controller mỏng, DTO, `ownedBy`, bất biến version publish, pattern frontend); sửa vi phạm hoặc ghi lại.
- [x] **M8-10** Quy ước facade trong Domain (người dùng duyệt 2026-10-29): CONVENTIONS viết lại theo "không facade cho I/O hạ tầng"; `StartImport` / `RunExtraction` inject filesystem + giới hạn import qua constructor, `StartAttempt` inject cache lock.
- [x] **M8-11** Tài liệu: định nghĩa `Readers/` và cách controller danh sách ghép hai domain (CONVENTIONS, ARCHITECTURE).
- [x] **M8-12** Larastan quét `tests/`; sửa lỗi kiểu trong test cũ.

Ba milestone dưới đây làm theo thứ tự người dùng chọn (2026-10-29): **M10 → M11 → M9**.

## M10 — Sau MVP: tài khoản

- [x] **M10-01** Tài liệu cho M9–M11: SPEC US-02–US-04, US-11 AC5, US-21–US-23, US-33–US-34; ADR-0020 (xoá tài khoản), ADR-0021 (ẩn đề thay vì xoá); cập nhật ADR-0010, GLOSSARY.
- [x] **M10-02** Sửa thông tin và đổi mật khẩu: Fortify `updateProfileInformation`, `updatePasswords` + HTTP test (US-02).
- [x] **M10-03** Quên / đặt lại mật khẩu: Fortify `resetPasswords`, link về SPA, email tiếng Việt, cùng một phản hồi dù email có tài khoản hay không + HTTP test (US-03).
- [x] **M10-04** Frontend: S-03 Tài khoản (thông tin, đổi mật khẩu), link ở header (US-02).
- [x] **M10-05** Frontend: link ở S-01, S-04 Quên mật khẩu, S-05 Đặt lại mật khẩu (US-03).
- [x] **M10-06** Xoá tài khoản: mỗi domain một Action xoá dữ liệu của người học; `DeleteAccount` ở App gọi lần lượt trong một transaction rồi xoá user; file PDF xoá sau commit (ADR-0020) + test.
- [x] **M10-07** Frontend: vùng Xoá tài khoản trên S-03 (US-04).

## M11 — Sau MVP: quản lý dữ liệu

- [x] **M11-01** Exam: đổi tên đề (`RenameExam`, `PUT /api/exams/{exam}`) + test (US-21).
- [x] **M11-02** Exam: ẩn / hiện lại đề (`archived_at`, `ArchiveExam`, `RestoreExam`); thư viện và `PublishedPassageReader` bỏ đề ẩn; `GET /api/exams?archived=1` + test (US-22, ADR-0021).
- [x] **M11-03** Frontend: đổi tên, ẩn đề, mục "Đề đã ẩn" trên S-20 (US-21, US-22).
- [x] **M11-04** Import: xoá lượt import lỗi cùng file PDF (`DeleteImport`, `DELETE /api/imports/{importJob}`) + nút trên S-11 (US-11 AC5).
- [x] **M11-05** Frontend: nút Tạm dừng trên màn Luyện tập (US-33).

## M9 — Sau MVP: xem lại bài cũ

- [x] **M9-01** API `GET /api/attempts`: attempt đã chấm, mới nhất trước, 20 dòng mỗi trang, lọc theo đề và chế độ; tên đề và passage đọc từ Exam + HTTP test (US-34).
- [x] **M9-02** Frontend: S-32 Lịch sử làm bài, bộ lọc trên URL, Xem thêm, link trong menu (US-34).
- [x] **M9-03** Frontend: S-20 **Xem đề** (S-12 chỉ đọc + Tạo phiên bản mới) và **Xem các lần làm** (US-23).

## M12 — Code đọc như viết tay

> **Dừng sau M12-01** (2026-12-08): backend chuyển sang Go ở repo mới. M12-04 (dọn frontend) làm ở repo Go, vì frontend được mang sang; các task dọn backend PHP huỷ.

Mục tiêu: code đọc như của một Laravel developer giỏi viết tay, không đổi hành vi và không hạ hàng rào chất lượng. Nguồn: báo cáo rà soát ngày 2026-12-08 (tóm tắt trong `PROGRESS.md`). Quy ước: `docs/CONVENTIONS.md` §7.1. Mọi task là refactor; test hiện có là lưới an toàn.

- [x] **M12-01** Quy ước: CONVENTIONS §7.1 (comment, docblock, trình bày), §6 (tên test), §9 (git theo thực tế), dòng controller invokable; `CLAUDE.md`, `backend/CLAUDE.md`, `frontend/CLAUDE.md`; README mục "How this was built".
- [ ] **M12-02** Backend `src`: bỏ mã SPEC/US/AC/S-xx/§ khỏi comment, xoá docblock chỉ tả UI / HTTP status, viết lại comment nén hoặc bị chép giữa hai domain; giữ phần "vì sao".
  Xong khi: `grep -rnE '\bSPEC\b|\bUS-[0-9]+|\bAC[0-9]+\b|\bS-[0-9]{2}\b|§' backend/src` rỗng; ADR chỉ còn ở nơi quyết định được thực thi.
- [ ] **M12-03** Backend `tests` và `database`: bỏ comment `// SPEC …` / `// ADR …` đầu file và comment AC inline.
- [ ] **M12-04** Frontend `src`: bỏ SPEC/AC trong JSDoc, comment và hậu tố `(ACn)` trong tên test.
- [ ] **M12-05** Guard: `scripts/check.sh` báo đỏ khi có mã truy vết trong code; ESLint `no-restricted-syntax` chặn mã AC trong tên test (ESLint core, không package mới).
- [ ] **M12-06** Trình bày: ngắt các dòng > 120 ký tự trong `backend/src`; siết `pint.json` (`phpdoc_line_span`, `method_argument_space: ensure_fully_multiline`, người dùng đã đồng ý 2026-12-08); `check.sh` kiểm độ dài dòng.
- [ ] **M12-07** Bất biến "attempt đã chấm có điểm" kiểm một lần ở model / VO; bỏ các `?? throw new LogicException` lặp trong Resource + unit test.
- [ ] **M12-08** Dọn `@throws` / `@param` thừa theo §7.1 (làm tay, không Rector).

## Sau MVP (chưa chia task)

Listening (upload audio từng Part) — làm sau M12. Writing Task 1 (crop ảnh biểu đồ từ PDF), Speaking.
