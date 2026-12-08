# PROGRESS

Cập nhật cuối mỗi phiên. Mới nhất ở trên.

## Trạng thái hiện tại

- **Milestone:** M0–M11 và M12-01 xong. **Repo đóng băng** (tag `laravel-final`): backend được viết lại bằng Go ở repo mới, PostgreSQL, giữ frontend React và hợp đồng API (người dùng quyết 2026-12-08).
- **Task tiếp theo:** không còn task ở repo này; xem PLAN của repo Go. Vẫn chờ API key: chạy thật M2-05, M5-04 (quyết "trường AI không chắc" US-12 AC3 cùng lúc), M2-06 eval, ảnh chụp README
- **Hoãn (người dùng quyết 2026-10-22):** chạy tay PDF thật của M2-05, chạy thử chấm Writing thật của M5-04, và M2-06 eval — chưa có API key (gói Claude không dùng được cho API); làm sau khi có key. Mock là extractor mặc định.
- **Đang vướng:** máy Windows hiện tại chưa có toolchain (PHP 7.4 thay vì 8.3, Node 20 thay vì 24, không có qpdf, Docker Desktop đang dừng, chưa `composer install` / `npm ci`) → chưa chạy được `scripts/check.sh`. Các task M12 có đổi code chờ môi trường.

## Nhật ký

### 2026-12-08 (phiên 15 — M12-01)
- Người dùng giao toàn quyền điều phối dự án, review, commit và push; chỉ hỏi khi cần quyết định.
- Rà soát "code trông như AI viết" (agent nghiên cứu đối chiếu laravel/framework v8, laravel/pulse v1, spatie/laravel-data 2, monica, cashier, laravel.io, guideline Spatie). Kết luận: kiến trúc Beyond CRUD không phải dấu hiệu AI; dấu hiệu là mã SPEC/ADR/AC rải trong code và tên test (176/354 file `backend/src`), docblock tả UI / HTTP status, giọng comment nén đồng đều, comment chép giữa domain, 119 dòng > 120 ký tự, `?? throw new LogicException` lặp trong Resource, và nhịp commit.
- **Người dùng quyết:**
  - Minh bạch việc dùng AI: giữ trailer, README thêm mục "How this was built", không viết lại lịch sử.
  - Hai chỗ CONVENTIONS lệch code → sửa tài liệu theo code: controller invokable cho mỗi use case; commit thẳng `main`, scope tuỳ chọn.
  - Đồng ý siết `pint.json` (M12-06).
  - Sau M12 làm Listening.
- **Mình quyết (điều phối):** giữ DTO cho Action 2 ID (reference implementation M1, `CONVENTIONS` §1); không thêm Rector; PLAN/PROGRESS cập nhật trong commit `docs:` riêng.
- **Chuyển hướng (người dùng quyết, cùng ngày):** người dùng chuyển nghề sang Go; viết lại backend bằng Go thuần (không Laravel Go, bản beta 0.1 mới ra 2026-12-02), ở **repo mới**, **PostgreSQL**, Claude viết toàn bộ code. Giữ frontend React và hợp đồng 38 endpoint. Huỷ M12-02 → M12-08 ở repo này; M12-04 làm ở repo Go.
- Xong M12-01: CONVENTIONS §7.1 mới, §6, §9, dòng controller; `CLAUDE.md` thêm mục "Viết như người viết tay" và quy trình commit + push; `backend/CLAUDE.md`, `frontend/CLAUDE.md`; README; PLAN thêm M12.

### 2026-10-29 (phiên 14 — M10, M11, M9)
- Rà soát tính năng: thiếu lịch sử làm bài Reading, quản lý tài khoản, quên mật khẩu, xem đề đã publish từ thư viện (nút "Tạo phiên bản mới" chỉ thấy ngay sau khi publish), đổi tên / ẩn đề, xoá import lỗi, tạm dừng bài Luyện tập.
- **Người dùng quyết:** làm M10 (tài khoản) → M11 (quản lý dữ liệu) → M9 (xem lại bài cũ). Bài Luyện tập có **Tạm dừng** để làm tiếp sau, thay cho "bỏ bài".
- **Mình quyết theo đề xuất đã gửi, người dùng không phản đối:** xoá đề = ẩn khỏi thư viện, giữ lịch sử (ADR-0021). Có làm xoá tài khoản (ADR-0020), vì nằm trong M10 người dùng đã chọn.
- Xong M10-01:
  - SPEC: US-02 (Tài khoản), US-03 (quên mật khẩu), US-04 (xoá tài khoản), US-11 AC5 (xoá import lỗi), US-21 (đổi tên đề), US-22 (ẩn đề), US-23 (xem đề, xem các lần làm), US-33 (tạm dừng), US-34 (lịch sử làm bài). Màn mới S-03, S-04, S-05, S-32.
  - PLAN: chia task M10, M11, M9.
  - ADR-0020: xoá tài khoản do App điều phối, mỗi domain có Action `Erase…Of`, một transaction, file xoá sau commit. ADR-0021: ẩn đề bằng `archived_at`, không xoá vĩnh viễn từng đề. ADR-0010 thêm mục cập nhật cho các tính năng Fortify mới.
  - GLOSSARY: `Account`, `Erase…Of`, `Archive` / `Restore`, `AttemptHistory`. ARCHITECTURE cập nhật theo.
- Xong M10-02:
  - Bật Fortify `updateProfileInformation` (`PUT /api/user/profile-information`) và `updatePasswords` (`PUT /api/user/password`); cả hai chạy với guard `web` (session SPA), trả 200 rỗng.
  - `App\Actions\Fortify\UpdateUserProfileInformation`: tên bắt buộc, email duy nhất trừ chính mình (Fortify đã chuyển email về chữ thường). `UpdateUserPassword`: `current_password` phải khớp, mật khẩu mới theo luật đăng ký, phiên hiện tại giữ nguyên.
  - 8 HTTP test. Mutation bỏ `ignore()` của luật unique / bỏ kiểm mật khẩu hiện tại → đỏ.
- Xong M10-03:
  - Bật Fortify `resetPasswords`: `POST /api/forgot-password`, `POST /api/reset-password` (không cần đăng nhập; `RouteAuthorizationTest` thêm hai URI này vào danh sách công khai).
  - `App\Notifications\ResetPasswordLink` (gửi qua `User::sendPasswordResetNotification`): email tiếng Việt, link về SPA `FRONTEND_URL/reset-password?token=…&email=…`. **Biến môi trường mới `FRONTEND_URL`** (mặc định `http://localhost:5173`), đã thêm vào `.env.example` và `config/app.php`.
  - `App\Http\Responses\ResetLinkRequestedResponse` được bind cho cả phản hồi thành công lẫn thất bại: email không có tài khoản hoặc xin lại quá sớm (broker chặn 60 giây) trả đúng cùng một JSON 200.
  - `ResetUserPassword`: mật khẩu mới theo luật đăng ký. Đặt lại xong không tự đăng nhập; link dùng một lần, hết hạn sau 60 phút.
  - 7 HTTP test. Mutation bỏ binding phản hồi thất bại / bỏ luật 8 ký tự → đỏ.
- Xong M10-04:
  - Feature mới `account`: S-03 `/account` gồm hai khối (`AccountSection` = `Card` có tiêu đề, là landmark `region`): `ProfileForm` (tên, email; email trùng → "Email này đã được dùng cho tài khoản khác.") và `PasswordForm` (sai mật khẩu hiện tại → báo ở đúng trường, giữ phần đã nhập; đổi xong thì form trắng lại).
  - Lưu thông tin xong thì tải lại `/api/me`, nên tên ở header đổi ngay. Tên ở header giờ là link tới S-03 (`aria-label` "Tài khoản: <tên>").
  - Luật trường dùng chung (`nameError`, `emailError`, `newPasswordError`, `confirmationError`) tách ra khỏi `validateRegister` để đăng ký, tài khoản, đặt lại mật khẩu cùng dùng. `useFormState` có thêm `reset()`.
  - 6 test luồng + 5 unit. Mutation bỏ `reset()` / bỏ tải lại learner → đỏ.
- Xong M10-05:
  - S-01 có link **Quên mật khẩu?** dưới ô mật khẩu. S-04 `/forgot-password` (`ForgotPasswordForm`): gửi xong thì form nhường chỗ cho đúng một câu thông báo, email nào cũng vậy.
  - S-05 `/reset-password?token=…&email=…` (`ResetPasswordForm`): thiếu token / email, hoặc server báo lỗi ở `email` (token sai, đã dùng, hết hạn) → "Link không còn hiệu lực" + link xin link mới. Thành công → `/login?notice=password-reset`.
  - `loginNotice.ts`: trang đăng nhập chỉ hiện thông báo cho giá trị `notice` đã khai báo (URL không đưa được chữ tuỳ ý lên trang). M10-07 dùng lại cho "đã xoá tài khoản".
  - 6 test luồng + 4 unit. Mutation bỏ nhánh link hết hạn → đỏ.
- Xong M10-06:
  - Mỗi domain một Action xoá dữ liệu của người học: `EraseImportsOf` (file PDF theo `source_documents`, xoá trong `DB::afterCommit`), `EraseExamsOf`, `EraseAttemptsOf`, `EraseWritingSubmissionsOf`, `EraseLearnerProfileOf`. Bảng con đi theo bảng cha nhờ cascade cùng domain.
  - `App\Actions\Account\DeleteAccount`: một transaction gọi lần lượt các Action trên, xoá session và token đặt lại mật khẩu, rồi xoá `users`. `DELETE /api/user` (`DeleteAccountRequest`: `current_password`) → 204.
  - **Bẫy:** `Auth::logout()` lưu remember token mới vào user, tức là `save()` trên model đã xoá → INSERT lại đúng dòng vừa xoá (204 mà user vẫn còn). Controller dùng `forgetUser()` + huỷ session. Đã ghi chú trong code.
  - 6 HTTP test. Danh sách bảng có `learner_id` đọc từ schema: một test bắt seed phải có dòng ở mọi bảng (bảng mới mà quên thêm sẽ đỏ), test xoá kiểm từng bảng về 0 và dữ liệu người khác còn nguyên; lỗi giữa chừng (`User::deleting` ném lỗi) → không mất dòng nào, file còn nguyên.
  - Mutation: bỏ `ownedBy` trong một Action, xoá file ngay thay vì sau commit, bỏ một domain, bỏ `forgetUser()` → đỏ.
- Xong M10-07, **M10 xong**:
  - S-03 có khối **Xoá tài khoản** (`DeleteAccountForm`): nhập mật khẩu → hộp xác nhận liệt kê những gì sẽ mất → `DELETE /api/user`. Sai mật khẩu → đóng hộp, báo ở ô mật khẩu. Xong → xoá toàn bộ cache như đăng xuất, về `/login?notice=account-deleted`.
  - `ConfirmDialog` có thêm `confirmVariant` (nút đỏ cho bước không hoàn tác).
  - 4 test luồng. Mutation bỏ bước xác nhận / không đóng hộp khi sai mật khẩu → đỏ.
- Xong M11-01:
  - `Exam\Actions\RenameExam` (`RenameExamData`) → `Exam::rename()`: bỏ khoảng trắng hai đầu, tên trống → `InvalidExamTitle` (422). Không tạo version mới: tên là của đề, ADR-0003 chỉ bảo vệ nội dung version.
  - `PUT /api/exams/{exam}` (`RenameExamRequest`: bắt buộc, tối đa 255 ký tự; `->can('update', 'exam')`) → 204, thư viện tải lại danh sách.
  - 3 test Action + 4 HTTP test. Mutation bỏ kiểm tên trống / bỏ `ownedBy` → đỏ.
- Xong M11-02:
  - Migration `exams.archived_at` (nullable). `Exam::archive()` (ẩn lại thì giữ ngày ẩn đầu tiên), `Exam::restore()`. Action `ArchiveExam`, `RestoreExam` nhận `learnerId` + `examId`.
  - `ExamQueryBuilder::libraryOf($learnerId, archived: bool)` + `notArchived()` / `archived()`. `ExamVersionQueryBuilder::ofExamsInLibrary()`; `EloquentPublishedPassageReader` dùng nó, nên đề ẩn không còn trong gợi ý luyện tập.
  - `POST /api/exams/{exam}/archive`, `POST /api/exams/{exam}/restore` → 204. `GET /api/exams?archived=1` (`ListExamsRequest`) trả các đề đã ẩn, cùng dạng `ExamSummaryResource`.
  - Attempt, outcome, mastery của đề ẩn giữ nguyên; đề ẩn vẫn mở được bằng id.
  - 4 test Action + 4 HTTP test + 1 test reader. Mutation bỏ lọc đề ẩn trong reader / trong thư viện, ẩn lại ghi đè ngày → đỏ.
  - Migrate DB dev: đã chạy.
- Xong M11-03:
  - Mỗi đề trên S-20 có **Đổi tên** (`RenameExamForm` mở ngay trong thẻ đề, dùng chung luật tên với S-13 qua `examTitleError`) và **Ẩn đề** (`ArchiveExamButton`, hộp xác nhận nói rõ lịch sử, band, thống kê vẫn giữ).
  - Dưới thư viện có `ArchivedExams`: nút **Đề đã ẩn (N)** (`aria-expanded`, mặc định đóng, ẩn khi N = 0) → `ArchivedExamItem` với **Hiện lại**. Lỗi tải danh sách đề ẩn chỉ báo ở khối đó, không che thư viện.
  - `queryKeys.archivedExams` nằm dưới `['exams']`, nên invalidate thư viện thì cả hai danh sách cùng tải lại; đổi tên / ẩn / hiện lại cũng tải lại gợi ý luyện tập.
  - **Bẫy đã tránh:** `fetchExams(archived = false)` không được truyền thẳng làm `queryFn`, vì TanStack gọi `queryFn` với context (truthy) → thư viện sẽ đọc nhầm đề ẩn. Mutation thử đúng chỗ này → 10 test đỏ.
  - 5 test luồng. Mutation không ẩn danh sách khi đóng → đỏ.
- Xong M11-04:
  - `Import\Actions\DeleteImport` (`DeleteImportData`): khoá dòng, chỉ import `Failed` mới xoá được (khác → `ImportNotDeletable`, 409); xoá import (source document theo cascade), file PDF xoá trong `DB::afterCommit`.
  - `DELETE /api/imports/{importJob}` → 204.
  - S-11: import lỗi có nút **Xoá** cạnh **Thử lại** (`DeleteImportButton`, hộp xác nhận nút đỏ, nói rõ file PDF cũng bị xoá).
  - 4 test Action (kể cả rollback giữ file) + 4 HTTP test + 2 test luồng. Mutation bỏ kiểm trạng thái / xoá file trước commit / không xoá file / bỏ qua xác nhận → đỏ.
- Xong M11-05, **M11 xong**:
  - S-30 chế độ Luyện tập có nút **Tạm dừng**: `flush()` lưu ngay câu đang chờ, rồi về trang chủ với router state `PAUSED_ATTEMPT_STATE`; trang chủ hiện "Đã lưu bài làm…". Attempt vẫn dở dang nên **Tiếp tục** ở trang chủ / thư viện mở lại như cũ. Không cần backend.
  - `useAnswerAutosave.flush()` giờ trả `Promise<boolean>`: `false` khi còn câu đang thử lại hoặc bị từ chối, và khi đó màn ở lại + báo lỗi (US-33 AC3).
  - Thi thử không có nút này (AC4).
  - 3 test luồng + 1 unit. Mutation bỏ ghi nhận câu lưu lỗi / bỏ state khi chuyển trang → đỏ.
- Xong M9-01:
  - `GET /api/attempts?examId=&mode=&page=` (`ListAttemptsController`, `PER_PAGE` = 20) → `{data: {attempts, nextPage}}` (`AttemptHistoryPageResource` / `AttemptHistoryItemResource`: đề, chế độ, vị trí + tiêu đề passage, điểm thô / số câu, band, thời điểm nộp).
  - Practice: `AttemptQueryBuilder::historyOf(AttemptHistoryFilter)` — chỉ attempt đã chấm, mới nhất trước (`scored_at`, `id`), lọc theo danh sách version id và chế độ. Phân trang `simplePaginate`.
  - Exam: `Readers\ExamVersionLabelReader` đặt tên version theo id (đề, các section), cả đề đã ẩn. Controller ghép theo id như S-20 (CONVENTIONS thêm ví dụ này).
  - Lọc theo đề: Practice chỉ biết version (ADR-0014), nên `ListAttemptsRequest::toFilter()` đổi `examId` thành version id của đề đó; đề người khác → 404.
  - 7 HTTP test. Mutation bỏ lọc đã chấm / đảo thứ tự / bỏ lọc đề / bỏ `nextPage` → đỏ.
- Xong M9-02:
  - S-32 `/attempts` (`AttemptHistoryPage`), menu **Lịch sử làm bài** (`end`, để màn làm bài `/attempts/7` không bị tô là đang ở lịch sử).
  - `attemptHistoryFilter.ts`: đọc / ghi `examId`, `mode` trên URL, giá trị lạ thì bỏ qua. `AttemptHistoryFilters`: chọn đề (cả đề đã ẩn, ghi "(đã ẩn)") và chế độ.
  - `AttemptHistoryList`: `useAttemptHistory` = `useInfiniteQuery` theo `nextPage`; nút **Xem thêm**. Chỉ lỗi lần tải đầu mới thay cả danh sách; lỗi khi tải thêm thì giữ các dòng đang có và báo lỗi. Rỗng: chưa nộp bài nào → link thư viện; lọc không ra → **Xoá bộ lọc**.
  - `AttemptHistoryItem`: đề, "Thi thử" / "Luyện tập · Passage N: tiêu đề", thời điểm nộp, điểm x/y, band; cả dòng là link tới S-31.
  - Nộp bài xong thì lịch sử được invalidate (`queryKeys.attemptHistory`).
  - 6 test luồng + 4 unit. Mutation lỗi tải thêm thay cả danh sách / mọi bộ lọc chung một key cache / bỏ đề đã ẩn khỏi bộ lọc → đỏ.
- Xong M9-03, **M9 xong**:
  - S-20: đề đã publish có **Xem đề** → S-12 chỉ đọc của phiên bản publish mới nhất; từ đó **Tạo phiên bản mới** (server trả bản nháp đang có nếu đã có, US-12 AC6). Trước đây nút này chỉ thấy được ngay sau khi publish.
  - Đề đã làm ít nhất một lần có link **Xem các lần làm** → `/attempts?examId=…` (dùng `historyPath`).
  - 2 test luồng (một test đi trọn: thư viện → xem đề chỉ đọc → mở bản nháp có sẵn). Mutation hiện link cả khi chưa làm → đỏ.

### 2026-10-29 (phiên 13 — M8)
- **Người dùng quyết:**
  - Đề tự soạn bắt đầu với 3 passage trống, không thêm / xoá passage. Publish chặn passage không có câu.
  - Số câu tự đánh lại liên tục.
  - Thêm / xoá nhóm và câu áp dụng cho mọi bản nháp, cả đề import.
  - Thêm nhóm nhập dạng câu, hướng dẫn và số câu; hệ thống tạo sẵn câu trống.
  - Xong chức năng thì rà soát kiến trúc toàn hệ thống (M8-09).
- Xong M8-01:
  - Chia task M8 trong PLAN.
  - SPEC: thêm US-13 (S-13 Soạn đề mới) và US-12 AC7 (sửa cấu trúc), AC8 (publish chặn passage / nhóm không có câu).
  - ADR-0019: số câu suy từ vị trí, đánh lại theo thứ tự ghi an toàn với unique (không dùng vùng số tạm vì cột `number` là tinyint), tối đa 40 câu.
  - GLOSSARY, ARCHITECTURE cập nhật theo.
  - Ngoài phần người dùng đã duyệt, mình thêm luật publish "nhóm không có câu" cùng loại với luật passage trống.
- Xong M8-02:
  - `Exam\Actions\StartBlankExamDraft` (`StartBlankExamDraftData`) dựng `ExamDraftData` Reading với `READING_PASSAGES` = 3 section trống, rồi gọi `CreateExamDraft`. Nhờ vậy dùng chung luật kiểm (tên trống → `InvalidExamDraft`) và event `ExamDraftCreated`.
  - `POST /api/exams` (`StartBlankExamRequest`: `title` bắt buộc, tối đa 255 ký tự; `module` theo enum) → 201 `ExamVersionResource`.
  - Test: 3 test Action và 7 HTTP test (401, 201 rồi đề hiện trong thư viện, 5 case 422). Mutation 3 → 2 passage hoặc đổi skill → đỏ. Riêng bỏ `ownedBy` khi đọc lại version vừa tạo thì test không bắt được, vì id đến từ chính Action. Vẫn giữ `ownedBy` theo quy ước.
- Xong M8-03:
  - `ExamVersion::renumberQuestions()` đánh số 1..N theo passage → nhóm → thứ tự trong nhóm, chỉ ghi câu nào đổi số.
    - Thứ tự ghi: câu tăng số thì ghi từ cuối, câu giảm số thì ghi từ đầu. Nhờ vậy không đụng unique `(question_group_id, number)`.
    - Mình đã đổi so với bản ADR đầu (dời ra vùng số tạm): cột `number` là tinyint, đề import có số tới 200, nên vùng tạm có thể tràn.
  - `ExamVersion::ensureRoomFor()` → `TooManyQuestions` (422, details `questionCount` / `adding` / `maximum`).
  - Action `AddQuestionGroup`: dạng câu, hướng dẫn, số câu → nhóm ở cuối passage, câu trống. Action `AddQuestion`: câu trống ở cuối nhóm. Cả hai trả lại version.
  - Thêm `Section::nextGroupPosition()`, `QuestionGroup::nextQuestionNumber()`.
  - Test: 6 test đánh số (gồm hai case mà ghi sai thứ tự sẽ đụng unique) và 12 test Action.
  - Mutation: 8/9 → đỏ. Riêng bỏ `ensureIsDraft()` trong `renumberQuestions()` thì không đỏ, vì `GuardsPublishedVersion` vẫn chặn khi lưu. Vẫn giữ để báo lỗi sớm.
- Xong M8-04:
  - Action `RemoveQuestion`: xoá câu rồi đánh lại số. Nhóm vẫn còn dù hết câu; luật publish ở M8-05 sẽ chặn trường hợp này.
  - Action `RemoveQuestionGroup`: xoá từng câu qua model (để `GuardsPublishedVersion` chạy, không dựa vào cascade của DB), xoá nhóm, `Section::compactGroupPositions()` dồn vị trí, rồi đánh lại số.
  - Gom helper test vào trait `tests/Domain/Exam/Concerns/WritesBlankDrafts`, theo mẫu `CreatesUploadedImports`.
  - Chạy Larastan riêng trên các test viết ở M7–M8 và sửa lỗi kiểu (truy cập phần tử collection có thể null, `pluck` ra `list<mixed>`).
  - 8 test. Mutation: bỏ dồn vị trí / bỏ đánh lại số / đảo điều kiện → đỏ. Bỏ `ensureIsDraft()` trong `RemoveQuestion` thì không đỏ (guard vẫn chặn khi xoá), giống M8-03.
- Xong M8-05:
  - `ExamVersion::publish()` duyệt passage → nhóm → câu.
  - `ExamVersionNotPublishable` thêm `emptyPassages` (vị trí passage) và `emptyGroups` (`{passage, group}`), có trong details và message.
  - 3 test domain; JSON 422 của HTTP test cập nhật.
  - Mutation bỏ từng luật / đảo điều kiện → đỏ. `sort()` số câu thiếu đáp án không có test bắt, vì sau khi đánh lại số thì thứ tự duyệt đã tăng dần. Giữ lại cho đề import chưa đánh lại số.
  - **Lưu ý cho M8-08:** `PublishPanel` hiện chỉ đọc `questionCount` / `questionsWithoutAnswer`. Phải đọc thêm hai field mới và kiểm tra trước ở client.
- Xong M8-06:
  - Route:
    - `POST /api/sections/{section}/question-groups` (`AddQuestionGroupRequest`: `questionType`, `instruction`, `questionCount` 1–40) → 201.
    - `POST /api/question-groups/{questionGroup}/questions` → 201.
    - `DELETE /api/question-groups/{questionGroup}` → 200.
    - `DELETE /api/questions/{question}` → 200.
  - Cả 4 route có `->can('update')` và trả cả `ExamVersionResource`, vì số câu phía sau đổi theo. Không có Resource mới nên type TS không đổi.
  - 16 HTTP test: 401, 201 / 200 kèm số đã đánh lại, 6 case 422 validation, 422 `too_many_questions`, 404 người khác, 409 version đã publish. `RouteAuthorizationTest` tự kiểm cả 4 route mới.
- Xong M8-07:
  - S-13 `/exams/new` (`NewExamPage` → `BlankExamForm`): tên đề (validate trống / quá 255 ký tự ở `blankExam.ts`, focus vào ô lỗi) và module dạng radio, mặc định Academic.
  - Mutation `useStartBlankExam` ghi bản nháp vào cache rồi mở S-12. Lỗi 422 từ server hiện ngay trên ô; lỗi khác hiện `Alert`.
  - Thư viện có nút **Tải đề PDF** / **Soạn đề mới** ở header, và cả trong trạng thái rỗng.
  - 6 test luồng + 3 unit. 4 mutation (bỏ trim, bỏ focus, bỏ map lỗi server, lệch giới hạn) → đỏ.
- Xong M8-08:
  - S-12 với bản nháp:
    - Mỗi passage có nút **Thêm nhóm câu vào Passage N**. Nút mở `NewQuestionGroupForm` (dạng câu, hướng dẫn, số câu; `validateNewGroup` kiểm số câu còn thêm được). Form unmount khi đóng nên lần sau mở ra trống; đóng xong trả focus về nút.
    - Mỗi nhóm có **Thêm câu** và **Xoá**; mỗi câu có **Xoá**. Xoá luôn hỏi xác nhận qua `RemoveControl` + `ConfirmDialog`, và đóng hộp thoại khi request xong.
    - Đủ 40 câu thì các nút thêm bị vô hiệu kèm lời giải thích.
    - Header hiện `N/40 câu`.
  - Mutation thêm / xoá thay cả version trong cache. Ô đang sửa dở không mất, vì editor giữ state cục bộ theo id.
  - Lỗi sửa cấu trúc dùng `structureErrorMessage`: hết chỗ / đã publish / lỗi chung.
  - `publishCheck` / `publishProblems` thêm passage và nhóm không có câu. `readPublishCheck` (chuyển từ PublishPanel sang logic thuần) đọc được details mới của server.
  - Test: 10 test luồng + 7 unit. 8 mutation (bỏ xác nhận, bỏ đóng hộp thoại, bỏ vô hiệu nút khi đủ 40, bỏ trả focus, bỏ trim, sai luật passage trống, bỏ thông báo hết chỗ) → đỏ.
- Xong M8-09, rà soát kiến trúc toàn hệ thống:
  - **Backend đạt:**
    - Không còn `app/`.
    - 32 controller đều mỏng: Action, Reader, hoặc một method có tên của QueryBuilder.
    - Mọi query đọc dữ liệu người học có `ownedBy`. Phần còn lại là khoá theo id sau khi đã kiểm bản ghi cha, hoặc job nội bộ.
    - Mọi Action nhận DTO (hoặc id với job / scheduler).
    - Mọi event là `ShouldDispatchAfterCommit`; job chỉ mang id.
    - Domain không gọi `Http`, không có prompt trong PHP, không join, không trả JSON thô.
    - Deptrac 0 vi phạm. Bất biến version publish có `GuardsPublishedVersion` cho section / nhóm / câu.
  - **Frontend đạt:**
    - Không `fetch` ngoài `apiRequest`; `useEffect` không dùng để tải dữ liệu (chỉ pdf.js, timer, dialog, localStorage).
    - Không ép kiểu `as` trong code chạy thật; màu đều theo token; không import tương đối.
    - Query key gom một chỗ; page không gọi API.
  - **Đã sửa trong lúc rà:**
    - Contract M7 `PublishedPassageCatalog::forLearner()` lệch CONVENTIONS (contract đọc phải là `…Reader::read()` trả `…Snapshot`). Đã đổi thành `PublishedPassageReader` / `PublishedPassageSnapshot` / `PassageQuestionSnapshot`; ADR-0018 thêm mục cập nhật.
    - Nhãn module Academic / General Training lặp ở 4 chỗ (một chỗ do M8-07 thêm). Đã gom vào `shared/ielts/modules.ts`.
    - Câu báo "đã publish" lặp trong `saveErrors.ts`. Đã thành một hằng.
  - **Cần người dùng quyết:** xem Ghi chú.
- Cập nhật README (đề tự soạn, sửa cấu trúc, ADR-0019, số test 708 / 243) và `frontend/CLAUDE.md`.
- **Người dùng quyết các phát hiện của M8-09:**
  - Viết lại luật facade theo ý nghĩa "phụ thuộc hạ tầng phải hiện rõ": cấm facade cho I/O hạ tầng, cho phép `DB`, `Event`, `Validator`, Carbon.
  - Sửa tài liệu `Readers/`.
  - `ListExamsController` giữ nguyên, ghi thành quy ước.
  - Bật Larastan cho `tests/`.
  - Chia thành M8-10 đến M8-12.
- Xong M8-11: CONVENTIONS có mục "Readers — dịch vụ đọc" và quy tắc controller danh sách ghép hai domain theo id; ARCHITECTURE sửa mô tả `Readers/`. Luật facade mới cũng đã vào CONVENTIONS; code theo ở M8-10.
- Xong M8-10, Domain không còn facade hạ tầng (chỉ còn `DB`, `Event`, `Validator`):
  - `StartImport` nhận `Filesystem\Factory` và `Import\Data\ImportSettings` (disk, thư mục, dung lượng tối đa, số trang tối đa). `ImportServiceProvider` dựng `ImportSettings` từ `config/import.php` mỗi lần resolve, nên test đổi config vẫn có hiệu lực.
  - `RunExtraction` nhận `Filesystem\Factory`.
  - `StartAttempt` nhận `Cache\LockProvider`. `PracticeServiceProvider` bind nó vào store cache mặc định, và báo lỗi rõ nếu store không cấp được lock.
  - 172 test của import / attempt xanh mà không phải sửa test. `Storage::fake` và `Config::set` vẫn có tác dụng qua các binding.
- Xong M8-12, Larastan level max quét cả `tests/`:
  - Đầu ra gọn của `laravel/pao` chỉ in 30 lỗi đầu; chạy `-v` mới thấy đủ 169 lỗi trong 12 file test cũ. Không có lỗi nào trong code chạy thật.
  - Sửa không dùng ép kiểu hay `@var` (còn bỏ được một `@var` inline có sẵn ở `ForeignRecordTest`):
    - Payload AI lồng nhau: `Arr::get` / `Arr::set` / `Arr::forget` / `Arr::array` / `Arr::string`. Data provider dạng closure sửa mảng chuyển thành đường dẫn + giá trị (`GradedEssayTest`).
    - Phần tử collection theo vị trí: helper `TestCase::at()`, fail rõ ràng thay vì lỗi null.
    - Vòng lặp thay cho higher-order proxy `->flatMap->groups`.
    - `Log::spy()` dùng object trả về.
    - Factory theo `class-string` đổi thành closure có kiểu trả về.
  - Một bẫy: `$this->artisan()` gán vào biến thì lệnh chỉ chạy khi biến bị huỷ (sau assertion). Đã gọi `->run()` tường minh và ghi chú lại.
  - Vẫn 708 test, số assertion không giảm. `phpstan.neon` thêm `tests`; CONVENTIONS và backend/CLAUDE.md ghi cách viết test đúng kiểu.

### 2026-10-27 (phiên 12 — M7)
- **Người dùng quyết:** thụt lề bằng tab cho frontend; PHP giữ 4 space (Pint 1.32 không có tuỳ chọn tab, thay Pint thì phải thêm package). Gợi ý luyện tập = passage có nhiều câu thuộc dạng yếu, bắt đầu Practice trên passage đó (không làm kiểu attempt "drill" mới).
- Frontend chuyển sang tab: `useTabs` trong Prettier, `.editorconfig`; CONVENTIONS ghi rõ. `generated.ts` (sinh tự động, Prettier bỏ qua) và `package-lock.json` giữ nguyên.
- Chia task M7 (PLAN), thêm SPEC US-51, ADR-0018 (gợi ý nằm trong LearnerProfile; Exam expose `PublishedPassageCatalog`; Deptrac cho LearnerProfile dùng `ExamPublic`), GLOSSARY: `PracticeRecommendation`, `RecommendedPassage`, `PublishedPassage`.
- Xong M7-01: `Exam\Contracts\PublishedPassageCatalog::forLearner()` → `PublishedPassage` (đề, version, section, vị trí, tiêu đề, `PassageQuestion` id + dạng; không có đáp án). `ExamVersionQueryBuilder::latestPublished()` (không còn version publish nào số lớn hơn của cùng đề) và `ofSkill()`. 8 test; thử bỏ lọc version mới nhất / lọc state của version mới hơn / đảo dấu so sánh / bỏ lọc skill / bỏ `ownedBy` → đỏ.
- Xong M7-02: `LearnerProfile\Readers\PracticeRecommendationReader` → `PracticeRecommendation` (dạng yếu + `Mastery` + tối đa 3 `RecommendedPassage`) cho 3 dạng yếu nhất. Xếp: chưa làm trong 7 ngày (`RECENT_DAYS`, mốc đúng 7 ngày coi là không gần đây) → nhiều câu dạng đó hơn → làm lâu hơn / chưa làm. Lần làm gần nhất = `max(occurred_at)` theo câu (`QuestionOutcomeQueryBuilder::lastOccurrenceOf`) gộp theo passage. Test dùng catalog giả (catalog thật đã có test ở M7-01). 9 test; 8 mutation (đảo thứ tự số câu, bỏ ưu tiên chưa làm gần đây, đổi `>` thành `>=` ở mốc 7 ngày, null xếp cuối, bỏ giới hạn 3 dạng / 3 passage, bỏ lấy mốc mới nhất trong passage, bỏ `ownedBy`) → đỏ.
- Xong M7-03: `GET /api/recommendations` (`ListPracticeRecommendationsController`) → `PracticeRecommendationResource` (`questionType`, `mastery`, `sampleSize`, `passages`) + `RecommendedPassageResource` (đề, version, section, vị trí, tiêu đề, `questionCount`, `lastPractisedAt`). Type TS sinh lại. 4 HTTP test (401, rỗng khi không có điểm yếu, JSON đầy đủ, dạng yếu không có passage — đề người khác không lọt vào).
- Xong M7-04: `useRecommendations` (`queryKeys.recommendations`, payload kiểm runtime); `profile/components`: `PracticeRecommendationsPanel` (S-50: skeleton, lỗi + thử lại, ẩn khi rỗng) → `PracticeRecommendationList` → `PracticeRecommendationCard` (một dạng yếu; AC4 rỗng → link `/imports/new`) → `RecommendedPassageItem` (nút **Luyện passage này** → `POST /attempts` Practice + chuyển trang; `aria-describedby` trỏ tên đề / passage vì nút trùng chữ). Trang chủ: `home/components/SuggestedPractice` (1 passage mỗi dạng, ẩn khi đang tải / lỗi / rỗng như các khối khác). `formatDate`. 7 test luồng + 1 unit; 4 mutation (bỏ giới hạn trên trang chủ, bỏ ẩn khi rỗng, gửi sai `sectionId`, bỏ `aria-describedby`) → đỏ.
- README: thêm gợi ý luyện tập vào màn Home / Statistics, số test 655 backend / 212 frontend.

### 2026-10-27 (phiên 11 — việc sau MVP người dùng duyệt)
- **Người dùng quyết:** bản ghi người khác → 404; nhận xét Writing giữ tiếng Việt; ADR-0005 giữ một policy chung + thêm chấm theo nhóm cho "Choose TWO"; chấp nhận bảng band hiện tại (mốc ielts.org + bảng sách Cambridge); làm thư viện S-20 và throttle đăng ký; "trường AI không chắc" quyết cùng lúc chạy M2-05 thật.
- Xong **thư viện đề S-20 đủ AC**: `GET /api/exams` thêm `attemptCount` (attempt đã chấm, cả Practice lẫn Test, gộp mọi version), `lastBand` (band của bài Test chấm gần nhất), `inProgressAttemptId` (attempt dở mới nhất, bỏ Test đã hết giờ). `Practice\Readers\ExamAttemptSummaryReader` nhận id version nhóm theo đề (Practice chỉ biết version, ADR-0014); `Exam::versionIds()`. SPA: "Đã làm N lần · Band gần nhất 7.0" / "Chưa làm lần nào", nút **Tiếp tục** (US-20 AC3 — trước đó bấm Luyện tập / Thi thử cũng mở lại attempt dở nhưng không có nút rõ ràng). 2 HTTP test + 2 test FE; thử bỏ lọc hết giờ / bỏ lọc band → đỏ.
- Xong **throttle đăng ký**: Fortify chỉ throttle login và không có chỗ gắn middleware cho route đăng ký → `CreateNewUser` tự giới hạn 10 lần / giờ / IP (`ATTEMPTS_PER_HOUR`), tính cả lần bị từ chối; quá hạn → 429 + `Retry-After`, SPA báo "thử lại sau ít phút" (đã có sẵn trong `describeError`). Test: IP khác không bị ảnh hưởng, hết giờ thì mở lại; bỏ throttle → đỏ.
- Sửa **trang chủ gọi API vòng lặp vô hạn khi lỗi** (tìm ra từ test logout chập chờn): `exams` / `imports` lỗi → HomePage render các khối con → `ImportActivity` mount một observer mới của `imports` → TanStack v5 fetch lại và đưa query chưa có data về `pending` → spinner, gỡ khối con → lỗi → mount lại… (hàng trăm request trong 3 s; production: một endpoint 500 là trang chủ dội request mãi). Giờ lỗi → `ErrorState` + "Thử lại", không mount khối con. Test: lỗi chỉ gọi 1 lần, thử lại xong số request đứng yên; bỏ sửa → đỏ. Test logout hết chập chờn dưới tải (3 bộ test song song).
- Xong **chấm "Choose TWO" theo nhóm** (ADR-0005 cập nhật): `ScoringPolicy` chấm cả nhóm (`QuestionGroupSnapshot` + câu trả lời theo id câu); `AcceptedAnswerPolicy` giữ luật cũ từng câu; `AnyOrderLettersPolicy` cho `MultipleChoiceMulti` — chữ đúng ở câu nào cũng được, chữ trùng chỉ tính một lần. Trước đó: đề import lưu 14 = D, 15 = B mà frontend gửi B, D (xếp theo bảng chữ cái) → đúng cả mà 0 điểm; còn lưu mỗi câu "B hoặc D" thì B, B được 2. `Attempt::groupsIn()`, `AnswerKey::same()`. Màn kết quả: mỗi câu của nhóm hiện cả bộ chữ. **Factory** từng chọn chữ ngẫu nhiên cho từng câu nên cặp có thể trùng chữ (test sẽ chập chờn với cách chấm mới) → chữ theo số câu. Test: 6 case nhóm + key "B hoặc D", đầu-cuối khi đảo thứ tự, HTTP kết quả, `AnswerKey::same`. Thử dùng lại policy cũ / bỏ kiểm chữ trùng → đúng test đỏ.
- Xong **404 cho bản ghi người khác** (SPEC §8, ADR-0006): `LearnerOwnsRecord` trả `Response::denyAsNotFound()`; mọi 404 của `/api` render cùng một body `{"error":{"code":"not_found",…}}` (`App\Http\Errors\NotFoundResponse`) — trước đó 404 của route model binding lộ tên class model (`No query results for model [Domain\…]`). `tests/App/Security/ForeignRecordTest`: bản ghi người khác và id không tồn tại trả y hệt nhau (4 loại bản ghi). Test 403 cũ đổi thành 404; frontend chỉ coi 404 là "không tìm thấy"; CONVENTIONS, ADR-0006, backend/CLAUDE.md, README cập nhật. Thử đổi về `deny()` → 14 test đỏ.

### 2026-10-27 (phiên 10 — M6)
- Xong M6-04 (rà soát bảo mật):
  - **Quyền sở hữu:** cả 14 route có bản ghi trong URL đều có `->can()`; route danh sách lọc `ownedBy`; id gửi trong body (`examVersionId`, `sectionId`, `questionId`) được kiểm phạm vi trong Action (đã có test). Thêm `tests/App/Security/RouteAuthorizationTest`: mọi route `/api` (trừ health / login / register) phải yêu cầu đăng nhập, mọi tham số bản ghi trong URL phải có `->can()` — route mới quên là test đỏ (đã thử).
  - **Rate limit AI (SPEC §8):** `App\Http\RateLimits\AiRateLimits` — theo người học / ngày, tính cả lần thử lại: import 10 (`POST /imports`, `…/retry`), chấm bài 20 (`POST /writing-submissions`, `…/retry`); giá trị trong `config/ai.php` (`AI_IMPORTS_PER_DAY`, `AI_GRADINGS_PER_DAY` thêm vào `.env.example`). Quá hạn → 429 dạng lỗi nghiệp vụ `ai_rate_limited` (kèm `limit`, `kind`, header `Retry-After`); SPA báo "đã dùng hết N lượt … hôm nay". 3 HTTP test + 2 test FE.
  - **Upload:** kiểm MIME thật (`mimetypes:application/pdf`) + kích thước ở request, kiểm lại ở `StartImport`, qpdf phải đọc được file; lưu tên UUID trên disk private theo learner, không bao giờ public; ghi DB lỗi → xoá file; qpdf gọi qua `Process` bằng mảng tham số (không qua shell). **Phát hiện:** giới hạn mặc định của PHP (2 MB / 8 MB) chặn PDF lớn trước khi tới Laravel → thêm `backend/php/uploads.ini` (51M / 55M), nạp bằng `PHP_INI_SCAN_DIR=":$(pwd)/php" php artisan serve` (đã kiểm: `artisan serve` truyền biến này xuống server con); README ghi cách đặt cho production.
  - Khác: CSRF + cookie Sanctum, đăng nhập có throttle (Fortify), đáp án không lộ trước khi nộp (có test), lý do lỗi kỹ thuật không trả ra API.
- **Cần người dùng quyết:** SPEC §8 ghi truy cập dữ liệu người khác → **404** (không tiết lộ bản ghi tồn tại), còn CONVENTIONS + code trả **403**. Đổi sang 404 là việc nhỏ (policy trả `Response::denyAsNotFound()` + sửa test 403) nhưng lệch tài liệu đã chốt nên chưa tự làm.
- Chưa làm (ngoài phạm vi): throttle cho đăng ký tài khoản (Fortify chỉ throttle login).
- **MVP M0–M6 xong.** Còn: M2-05 / M5-04 chạy thật (cần API key), M2-06 eval, ảnh chụp README.
- Xong M6-03 (trừ ảnh chụp): `README.md` ở gốc repo, tiếng Anh cho người xem portfolio — tính năng, bảng các màn hình, sơ đồ kiến trúc + luồng AI (Mermaid), stack, chất lượng (611 test BE, 198 test FE, các cổng kiểm tra), cách chạy (mock khi không có API key), bảng ADR chính, sơ đồ repo. **Còn thiếu ảnh chụp màn hình:** chưa chụp được từ trình duyệt thật — chỗ để ảnh đánh dấu bằng comment `docs/screenshots/`.
- Xong M6-02: (1) phiên hết hạn giữa chừng: 401 ở bất kỳ query / mutation nào → `queryClient` đặt learner = null → về login và quay lại đúng trang (trước đó chỉ hiện lỗi chung). (2) Autosave tự thử lại khi mất mạng / 5xx / 429 sau 2 s, 5 s, rồi mỗi 10 s, báo nhẹ "Mất kết nối — đang thử lưu lại…"; câu trả lời mới hơn thay giá trị đang chờ, `flush()` khi nộp gửi ngay; rời màn thì gửi nốt một lần, không thử lại mãi (SPEC §8). (3) `Skeleton` / `ListSkeleton` thay spinner ở import, thư viện đề, lịch sử Writing, các bảng thống kê. Rà lại: mọi màn đã có loading / rỗng / lỗi; lỗi khi render có `RouteErrorPage`. 3 test mới; thử bỏ thử lại / bỏ xử lý 401 → đúng test đỏ.
- Xong M6-01: `GET /api/attempts/in-progress` (`Practice\Readers\AttemptsInProgressReader`: attempt dở dang của mình, mới nhất trước, bỏ Test đã hết giờ; tên đề, passage, số câu đã làm / tổng). Trang chủ S-00: "Bài đang làm dở" + Tiếp tục, "Import gần đây" (đang chạy hoặc trong 24 giờ, link Review bản nháp / Xem lỗi), "Nên luyện thêm" (tối đa 3 điểm yếu: Reading trước, rồi tiêu chí Writing), người mới (chưa có đề, chưa import) thấy "Bắt đầu trong 3 bước" (US-60 AC1–AC2). 1 HTTP test + 10 test FE.
- **Tài liệu mâu thuẫn — cần người dùng quyết:** (1) SPEC §8 ghi truy cập dữ liệu của người khác → **404**, còn CONVENTIONS + code đang trả **403** (policy `->can()`); đề xuất xử lý ở M6-04. (2) SPEC §8 "lỗi mạng khi autosave hiện báo nhẹ và **tự thử lại**" — hiện chỉ thử lại khi người học sửa câu trả lời; sẽ làm ở M6-02.
- Vẫn còn từ M3-09: thư viện S-20 chưa có số lần làm / band gần nhất (US-20 AC1); "Tiếp tục" giờ có ở trang chủ.

### 2026-10-27 (phiên 10 — M5)
- Xong M5-06. API: `POST /api/writing-submissions` (201), `GET /api/writing-submissions` (mới nhất trước), `GET /api/writing-submissions/{id}` (bài, đề, band tổng, 4 tiêu chí với nhận xét + lỗi trích dẫn, `failureCode`; không trả lý do kỹ thuật), `POST …/{id}/retry` (409 `grading_not_retryable`), `GET /api/stats/writing-criteria` (`LearnerProfile\Readers\CriterionOverviewReader`: trung bình từng tiêu chí, điểm yếu, kèm số của luật), `GET /api/stats/writing-bands`. `InvalidEssay` → 422. Policy cho `WritingSubmission`. 9 HTTP test.
- Frontend (feature `writing`, menu "Writing"): S-40 `/writing/new` (đếm từ trực tiếp, < 250 từ cảnh báo nhưng vẫn nộp được — AC1; đồng hồ 40 phút tuỳ chọn chỉ hiển thị — AC2; bản nháp lưu localStorage qua `useLocalDraft`, nộp xong thì xoá — AC3), S-41 `/writing/:id` ("Đang chấm" + polling 3 s; lỗi → lý do + Chấm lại — AC4; band ước lượng, 4 tiêu chí: band, nhận xét, câu gốc → gợi ý + giải thích; ghi chú điểm do AI ước lượng — US-41), S-42 `/writing` (lịch sử: ngày, đề rút gọn, band / trạng thái; biểu đồ band — US-42). Màn thống kê thêm bảng tiêu chí Writing (US-50 AC5) và biểu đồ band Writing (AC4). Biểu đồ band tổng quát thành `shared/ui/BandLineChart`; `useCountdown`, `CountdownClock`, `bandChart` chuyển sang `shared`. 11 test FE mới; thử tắt polling khi đang chấm → đúng test đỏ.
- Sửa trong lúc làm: đồng hồ 40 phút mất 1 giây mới hiện số (`useCountdown` chỉ tính lúc mount) → tách `RunningTimer` mount khi bật. **M5 xong** (trừ chạy chấm thật chờ API key).
- Xong M5-05: bảng `criterion_outcomes` (band từng tiêu chí của mỗi bài đã chấm; unique `(submission_id, criterion)`) và `criterion_masteries` (`average_band`, `sample_size`). Interface `CriterionMasteryCalculator` + `RecentAverageCalculator` (trung bình 5 bài gần nhất); `CriterionWeaknesses::among()` (≥ 3 bài và thấp hơn trung bình 3 tiêu chí kia ≥ 0.5 band, yếu nhất trước). Listener `UpdateMasteryOnEssayGraded` (queue) → `RecordEssayOutcome` (idempotent theo bài; phát `CriterionMasteryUpdated` cho 4 tiêu chí, `CriterionWeaknessIdentified` chỉ khi tiêu chí vừa trở thành điểm yếu). 9 test (gồm end-to-end: nộp bài → chấm Mock → hồ sơ cập nhật); thử bỏ điều kiện "vừa trở thành" → đúng test đỏ.
- Xong M5-04 (code + test; chạy thật chờ API key như M2-05): `Support\Ai\ClaudeEssayGrader` — prompt `resources/prompts/assessment/grade-task2.v1.md` (giám khảo IELTS, chấm 4 tiêu chí theo band descriptors công khai, không tự nâng điểm, < 250 từ bị trừ ở Task Response; đề bài / bài viết bọc thẻ XML và coi là dữ liệu, không phải chỉ dẫn), structured output JSON schema, kiểm `stop_reason` (refusal / max_tokens → `InvalidGradingResponse`), validate lại qua `GradedEssay`, log chỉ model / token / thời gian / band (không log bài). `config/ai.php` nhánh `grade` (model `claude-opus-5-5`, effort `medium`, `max_tokens` 16000, timeout 240 s < job 300 s); `.env.example` thêm `AI_GRADE_MODEL`, `AI_GRADE_EFFORT`. Binding: `testing` hoặc không có key → Mock. `GradeEssay` bắt `AiRequestRejected` → `grading_error`. 9 test mới (`Http::fake`, không gọi API thật).
- **Cần người dùng xem (quyết định sản phẩm nhỏ):** nhận xét và giải thích lỗi viết **tiếng Việt**, câu trích và gợi ý sửa giữ tiếng Anh — vì người học là người Việt. Đổi được bằng prompt v2.
- Refactor: `AiRequestRejected` chuyển từ `Import\Exceptions` sang `Shared\Exceptions` (ClaudeClient dùng chung); phần đọc response (stop reason, text, model, token) tách thành `Support\Ai\ClaudeResponse`, extractor và grader cùng dùng — test extractor giữ nguyên, vẫn xanh.

### 2026-10-22 (phiên 9 — M5)
- Xong M5-03: `SubmitEssay` (đề bài / bài viết trống → `InvalidEssay`; đếm từ theo khoảng trắng; `Submitted`; `EssaySubmitted`; dispatch `GradeEssayJob` queue `ai` sau commit). `GradeEssay` (nhận việc `Submitted → Grading`, đã xong / đã lỗi → bỏ qua; output AI sai → `Failed` + `invalid_ai_response`; lỗi khác ném lại cho queue). `GradeEssayJob` (tries 3, backoff 60/300, timeout 300 < `retry_after` 660; hết lượt → `grading_error`). `RecordGradingFailure`, `RetryGrading` (chỉ `Failed`, `GradingNotRetryable`). Event `EssayGraded` mang band tổng + band từng tiêu chí + thời điểm chấm (cho M5-05), `GradingFailed`. 9 test (gồm end-to-end trên queue sync với Mock).
- Ghi chú cho M5-04: `ClaudeClient` đang ném `Import\Exceptions\AiRequestRejected` — cần chuyển exception này sang Shared để Assessment bắt được (lỗi 4xx → `grading_error`).
- Xong M5-02: `Assessment\Grading\EssayGrader::grade(EssayToGrade): GradingResult` (điểm 4 tiêu chí + `AiUsage`). `GradedEssay::fromAiResponse(json, essay)` validate (đủ 4 tiêu chí, không trùng, band 0–9 bước 0.5, có nhận xét) → `CriterionScores`; lỗi → `InvalidGradingResponse`. Lỗi trích dẫn mà câu trích **không có trong bài** (so không phân biệt hoa thường / khoảng trắng) bị bỏ — người học chỉ thấy chữ mình đã viết. `Support\Ai\MockEssayGrader` đọc `resources/fixtures/ai/grade-task2.json` qua cùng bước validate (`{{excerpt}}` = 6 từ đầu bài). Binding ở `AssessmentServiceProvider` (luôn Mock tới M5-04). 14 test.
- Refactor: `AiUsage` chuyển từ `Import\Data` sang `Shared\Data` (Import và Assessment cùng dùng).
- Xong M5-01: bảng `writing_submissions` (đề bài nhập tay, bài viết, số từ, state, `overall_band`, `criterion_scores` JSON, thời điểm chấm, `failure_code` / `failure_reason`, model + token). State `Submitted → Grading → Graded | Failed`, `Failed → Grading` (chấm lại). Enum `WritingCriterion` ở **Shared** (Assessment chấm theo, LearnerProfile đo mastery theo — M5-05), enum `GradingFailure`. VO `CriterionScore` (tiêu chí, `Band`, nhận xét, `WritingIssue` trích câu gốc → gợi ý + giải thích), `CriterionScores` (đúng một điểm cho mỗi tiêu chí, `overallBand()`), cast `CriterionScoresCast`. Model: `startGrading()`, `markAsGraded()`, `markAsFailed()`. 19 test.
- Quyết định: band tổng của bài = trung bình 4 tiêu chí làm tròn tới 0.5 gần nhất, .25 và .75 làm tròn lên (cách IELTS làm tròn điểm trung bình) — tính trong code, không lấy band tổng AI tự đưa.

### 2026-10-22 (phiên 9 — M4)
- Xong M4-04: S-50 `/stats` (feature `profile`, menu "Thống kê"). Bảng mastery 13 dạng câu, mỗi dòng một thanh (thanh và vạch ngưỡng 60% chung một trục), giá trị ở đầu thanh, số câu (AC1); < 8 câu → thanh xám + "Chưa đủ dữ liệu (n/8 câu)" (AC2); danh sách điểm yếu yếu nhất trước, ghi luật (AC3); biểu đồ đường band Reading theo thời gian (SVG tự vẽ, điểm nhận focus/hover có tooltip, nhãn giá trị cuối, bảng "Xem dạng bảng") (AC4). Màu kiểm bằng validator của skill dataviz (brand-600 đạt; xám chỉ dùng cho "chưa đủ dữ liệu" kèm chữ). 9 test. Writing (AC4 phần Writing, AC5) chờ M5. **M4 xong.**
- Chưa kiểm bằng trình duyệt thật (bước "render và nhìn" của skill dataviz) — app chưa có dark mode nên biểu đồ chỉ có bản sáng.
- Xong M4-03: `GET /api/stats/mastery` (đủ 13 dạng câu — dạng chưa làm có `mastery: null`, `sampleSize: 0`; `hasEnoughData`, `isWeakness`; `weaknesses` sắp yếu nhất trước; kèm `window` / `minSampleSize` / `weaknessBelow` để màn hình giải thích đúng luật ADR-0011) qua `LearnerProfile\Readers\MasteryOverviewReader`. `GET /api/stats/reading-bands` (attempt Test đã chấm, cũ → mới: band, điểm thô, thời điểm) qua `AttemptQueryBuilder::bandHistoryOf()`. 3 HTTP test. Band Writing theo thời gian (US-50 AC4) và tiêu chí Writing (AC5) chờ M5.
- Xong M4-02: listener `UpdateMasteryOnAttemptScored` (queue `default`, tries 3) → Action `RecordAttemptOutcomes`: tạo `LearnerProfile` nếu chưa có; attempt đã ghi → bỏ qua (thêm lớp chặn unique khi hai worker chạy cùng lúc); ghi từng câu; tính lại mastery của mỗi dạng câu có trong attempt bằng `MasteryCalculator` (20 câu gần nhất); phát `QuestionTypeMasteryUpdated` mỗi dạng, `WeaknessIdentified` chỉ khi dạng vừa **trở thành** điểm yếu. `AttemptScored` thêm `scoredAt` (listener chạy trễ vẫn đúng thứ tự thời gian). Đăng ký listener + binding ở `LearnerProfileServiceProvider`. 6 test (gồm end-to-end: nộp bài → 40 outcome, 8 dạng câu); thử bỏ điều kiện "vừa trở thành" → đúng test đỏ.
- Xong M4-01: bảng `learner_profiles` (1 dòng / người học), `question_outcomes` (mỗi câu của mỗi attempt đã chấm: `attempt_id`, `question_id` — id domain khác, không FK; `question_type`, `is_correct`, `occurred_at`; unique `(attempt_id, question_id)` để nhận event nhiều lần vẫn ghi một lần), `question_type_masteries` (unique `(learner_id, question_type)`, `mastery` 0–1, `sample_size`). VO `Mastery` (`isWeakness()`: ≥ 8 mẫu và < 0.6 — hằng số có tên). Interface `MasteryCalculator` (`window()`, `calculate(list<bool>)`) + `RecentAccuracyCalculator` (20 câu gần nhất). `QuestionOutcomeQueryBuilder::latestOfType()`. 8 test.
- Quyết định: LearnerProfile tự lưu lịch sử từng câu (`question_outcomes`) vì không được đọc bảng của Practice (ADR-0014) mà ADR-0011 cần "20 câu gần nhất của mỗi dạng". Thứ tự trong cùng một attempt = thứ tự ghi (theo đề).

### 2026-10-22 (phiên 9 — M3)
- Xong M3-10: S-31 `/attempts/:id/result`: điểm thô x/số câu, band (chỉ Thi thử), giờ nộp (AC1); từng câu — câu trả lời / "Bỏ trống", đúng/sai, đáp án chấp nhận, dạng câu (AC2); bảng đúng/tổng theo dạng câu có thanh tỉ lệ (AC3); 409 (chưa nộp) → giải thích. 5 test. **M3 xong.**
- Xong M3-09: S-30 `/attempts/:id` (feature `practice`). Hai cột cuộn riêng: passage / nhóm câu; Test có tab Passage 1–3 (AC1). Ô trả lời theo dạng: radio (TFNG/YNNG, MC một đáp án), checkbox cả nhóm (MC "chọn TWO" — mỗi câu một chữ cái, xếp alphabet, khoá khi đủ số), dropdown (matching, chọn từ danh sách — kèm danh sách lựa chọn), ô chữ có giới hạn từ (AC2). Autosave 1 s/câu, lưu nối tiếp theo câu, `flush` trước khi nộp và khi rời màn; mở lại có nguyên câu trả lời (AC3). Thanh số câu, câu đã làm tô màu, bấm để nhảy tới (AC4). Hộp xác nhận nêu số câu chưa làm (`ConfirmDialog` trên `<dialog>`) (AC5). Thi thử: đồng hồ tính từ `deadline` server, nhắc 10 phút / 1 phút, hết giờ tự nộp, server báo đã đóng → sang kết quả, `beforeunload` (US-31 AC1–AC4).
- **Ngoài kế hoạch (thiếu trong PLAN):** màn thư viện S-20 `/exams` bản tối giản — không có nó thì không có chỗ bắt đầu làm bài. Có: danh sách đề của mình, Review (bản nháp), Luyện tập (chọn passage) / Thi thử 60 phút (đã publish); bắt đầu lại = tiếp tục attempt dở (API trả về attempt đang làm). **Chưa có:** số lần đã làm, band gần nhất (US-20 AC1), nút "Tiếp tục" riêng (AC3) — `GET /api/exams` chưa trả các thông tin này; đề xuất làm cùng M6-01.
- Dùng chung mới: `shared/ielts/` (questionTypes chuyển từ `features/exams`, readers dùng chung cho payload, wordLimit), `ConfirmDialog`, `useBeforeUnload`; `renderApp` nhận option user-event. 26 test FE mới; thử bỏ debounce / bỏ `flush` trước khi nộp → đúng test đỏ.
- Chưa kiểm bằng trình duyệt thật.
- Xong M3-08: `POST /api/attempts` (201 mới / 200 đang làm dở), `GET /api/attempts/{id}` (đề trong phạm vi + câu trả lời đã lưu, **không có đáp án** — có test chặn rò rỉ; Test quá hạn → nộp luôn rồi trả `status: scored`), `PUT /api/attempts/{id}/answers/{questionId}` (autosave), `POST /api/attempts/{id}/submit` (tóm tắt: status, điểm, band), `GET /api/attempts/{id}/result` (chưa chấm → 409 `attempt_not_scored`; từng câu: câu trả lời, đúng/sai, đáp án chấp nhận, dạng câu, section; tổng hợp theo dạng câu). Domain: `OpenAttempt` / `OpenAttemptResult` trả `AttemptSheet` (attempt + snapshot). Lỗi: `InvalidAttempt`, `QuestionNotInAttempt` → 422; `AttemptNotInProgress`, `AttemptDeadlinePassed`, `AttemptNotScored` → 409. Policy `LearnerOwnsRecord` + `PracticeServiceProvider`. Type TS thêm `AttemptMode` (thư mục `Practice/Enums`). 11 HTTP test.
- Quyết định: nộp bài trả về bản tóm tắt; màn kết quả tải chi tiết qua `/result` (mỗi controller gọi đúng một Action). Giới hạn từ hiển thị lấy từ hướng dẫn nhóm, không từ đáp án.
- Xong M3-07: `AttemptQueryBuilder::overdue(now)` (Test đang làm, `deadline` + ân hạn đã qua). `SubmitOverdueAttempt` (khoá, kiểm lại quá hạn, nộp + chấm qua `SubmitAttempt`), `SubmitOverdueAttempts` (quét; một attempt lỗi thì `report()` và làm tiếp). Lệnh `practice:submit-overdue` chạy mỗi phút (`routes/console.php`, `withoutOverlapping`). Request trễ: `SaveAnswer` nộp attempt quá hạn rồi mới từ chối câu trả lời. 4 test; thử bỏ ân hạn khỏi truy vấn → đúng test đỏ.
- Sự cố: command trong `src/App/Console/Commands` không được nhận (discovery tính đường dẫn trước `useAppPath`) → đăng ký thư mục trong `bootstrap/app.php`. Ghi vào backend/CLAUDE.md, cùng bẫy Pint đổi tên helper `test…`.
- Xong M3-06: `SubmitAttempt` (khoá dòng, `InProgress → Submitted`, phát `AttemptSubmitted`, chấm ngay trong cùng transaction); đã nộp rồi → trả về nguyên trạng, không lỗi (bấm hai lần / scheduler M3-07 tranh với người học). `ScoreAttempt::execute(attemptId)`: chấm mọi câu trong phạm vi (`questionsIn`) bằng `ScoringPolicyResolver`, ghi `is_correct` cho mọi câu — câu bỏ trống cũng có dòng (`answer` null, sai) để kết quả / thống kê thấy đủ câu; `raw_score`, `question_count`, band (chỉ Test, theo module); `Submitted → Scored`; phát `AttemptScored` mang `results: list<QuestionResult>` (`questionId`, `questionType`, `isCorrect`, `answeredAt` = lần autosave cuối). `QuestionResult` ở `Practice/Events/Data/` (API công khai, chỉ dùng Shared). `BandCast` (Shared) → `Attempt::$band` là VO `Band`. 9 test; thử cho Practice có band → đúng test đỏ.
- Quyết định: chấm đồng bộ ngay khi nộp (không queue) — chỉ so chuỗi 40 câu, nhanh; kết quả có ngay cho SPEC US-32.
- Xong M3-05: `Practice\Scoring\BandConverter::convert(Module, Skill, rawScore): Band` (VO `Band` có sẵn trong Shared). Bảng Reading Academic và General Training đủ từng dòng; Listening chưa có bảng → exception. 26 test: khớp mọi mốc ielts.org, biên từng dòng, không giảm khi điểm tăng, GT luôn ≤ Academic.
- **Nguồn bảng (cần người dùng xem):** trang ielts.org "IELTS scoring in detail" (đã đọc lại hôm nay) chỉ công bố các mốc — Academic 15→5, 23→6, 30→7, 35→8; GT 15→4, 23→5, 30→6, 35→7 — và ghi số câu cần cho mỗi band thay đổi nhẹ theo từng đề. Các dòng còn lại theo bảng in trong sách Cambridge IELTS; không mở được bản online chính thức để đối chiếu từng dòng, nhưng bảng khớp mọi mốc ielts.org. Dưới dòng thấp nhất (Academic < 4, GT < 6) → band 2.0 (tự quyết, sách không có).
- Xong M3-04: `Practice\Scoring\ScoringPolicy` (`score(QuestionSnapshot, string): bool`), `ScoringPolicyResolver::for(QuestionType)` bằng `match` phủ hết enum (thêm dạng câu mà quên chọn cách chấm → Larastan báo). 25 test theo từng dạng câu (TFNG/YNNG, MC, MC nhiều đáp án, matching các loại, completion, diagram, short answer): hoa thường / khoảng trắng thừa bỏ qua; chính tả, gạch nối, định dạng số phải khớp; "TRUE" ở câu YES/NO là sai; viết tắt "NG" là sai.
- **Cần người dùng xem (lệch nhẹ ADR-0005):** ADR dự kiến mỗi nhóm `QuestionType` một implementation. Khi viết thì mọi dạng Reading MVP chấm giống hệt nhau (so với đáp án chấp nhận qua `AnswerKey::accepts`); kiểm giới hạn từ riêng cho dạng điền từ là code chết vì `AnswerKey` đã từ chối đáp án vượt giới hạn. Nên hiện chỉ có **một** policy `AcceptedAnswerPolicy`, resolver vẫn chọn theo từng dạng — dạng có luật riêng sau này thêm policy mới. Chưa sửa ADR.
- Xong M3-03: `SaveAnswer` (khoá dòng attempt; `Attempt::ensureAcceptsAnswers()` — đã nộp → `AttemptNotInProgress`, Test quá `deadline` + `DEADLINE_GRACE_SECONDS` (10 s, ADR-0007) → `AttemptDeadlinePassed`; câu ngoài phạm vi → `QuestionNotInAttempt`). `updateOrCreate` theo `(attempt_id, question_id)`: lưu lại không tạo dòng mới, chỉ đổi `updated_at`; câu trả lời được trim, rỗng → null (xoá). `Attempt::questionsIn(ExamVersionSnapshot)`: câu của section (Practice) hoặc cả đề (Test) — dùng lại khi chấm. 10 test; thử bỏ thời gian ân hạn / bỏ lọc theo section → đúng test đỏ.
- Quyết định: không phát event cho mỗi lần autosave (quá dày, chưa ai cần). Tự nộp khi quá hạn để M3-07; ở đây chỉ từ chối.
- Xong M3-02: `StartAttempt` đọc version qua `PublishedExamReader` (bản nháp / của người khác → `PublishedExamNotFound`). Practice cần `sectionId` thuộc version; Test không nhận section, `deadline = now + 60 phút` (`READING_TEST_MINUTES`). Sai → `InvalidAttempt`. Phát `AttemptStarted` (mode dạng chuỗi) sau commit. 10 test; thử bỏ tìm attempt dở / bỏ kiểm section → đúng test đỏ.
- Quyết định: bắt đầu lại khi đang có attempt `InProgress` cùng version + mode + section → trả về attempt đó (nút "Tiếp tục", SPEC US-20 AC3; Test giữ nguyên deadline). Hai request song song được tuần tự hoá bằng `Cache::lock` theo learner + version (driver database / array đều hỗ trợ lock).
- Sửa: migration của M3-01 đặt nhầm ngày 2026-10-23 → đổi thành `2026_10_22_000004/5` (chưa push; dev DB đã rollback + migrate lại).
- Xong M3-01: bảng `attempts` (`exam_version_id`, `section_id` là id của Exam — index, không FK (ADR-0014); `mode`, `state`, `started_at`, `deadline` (chỉ Test), `submitted_at`, `scored_at`, `raw_score`, `question_count`, `band` decimal(2,1); index `(state, deadline)` cho scheduler tự nộp) và `attempt_answers` (`question_id`, `answer`, `is_correct`; unique `(attempt_id, question_id)` — autosave ghi đè). Enum `AttemptMode` (`practice` | `test`), state `AttemptState`: `InProgress → Submitted → Scored`. `AttemptQueryBuilder::inProgress()`. Factory: mặc định Test đang làm trên một version đã publish của chính người học; `forVersion()`, `practice(sectionId)`, `submitted()`, `scored()`. 15 test. Migrate dev DB OK.
- Quyết định: cột điểm (`raw_score`, `question_count`, `band`, `scored_at`) tạo luôn ở bảng `attempts` (thuộc định nghĩa Attempt; M3-06 ghi vào). Thời điểm trả lời đầu / cuối của một câu = `created_at` / `updated_at` của `AttemptAnswer` (ADR-0007 đo thời gian theo autosave).

### 2026-10-22 (phiên 9 — M2)
- Xong M2-09: S-12 `/exam-versions/:id/review` (feature `exams`). Tab Passage 1/2/3 (`Tabs` ARIA, phím mũi tên); trái passage (tiêu đề + nội dung), phải nhóm câu (dạng câu, hướng dẫn — giới hạn từ đọc từ đây, lựa chọn chung) và từng câu (nội dung, lựa chọn riêng, đáp án chấp nhận: tick khi là danh sách đóng — TFNG/YNNG/nhãn lựa chọn, gõ từng cách viết khi là điền từ) (AC1–AC2). Câu thiếu đáp án gắn nhãn đỏ, tab đếm số câu cần xem, bộ lọc "Chỉ hiện câu cần xem" (AC3). Mỗi khối có nút Lưu riêng + "Chưa lưu thay đổi" / "Đã lưu" (AC4). Publish bị khoá khi ≠ 40 câu hoặc còn câu thiếu đáp án, liệt kê vấn đề (tính ở client, thay bằng danh sách server khi server từ chối) (AC5). Đã publish → chỉ đọc + "Tạo phiên bản mới" chuyển sang bản nháp mới (AC6).
- Quyết định: lưu tường minh theo khối (không autosave) — SPEC AC4 cho phép; sau khi lưu chỉ thay khối đó trong cache nên input chưa lưu ở khối khác còn nguyên; tab và bộ lọc ẩn bằng `hidden` thay vì unmount. Giới hạn từ không kiểm ở client (luật đếm từ chỉ ở `WordLimit` backend), client hiện giới hạn và giải thích lỗi server.
- "Trường AI không chắc" (SPEC AC3): extractor hiện không trả về độ chắc chắn nên chưa có gì để đánh dấu; chỉ đánh dấu câu thiếu đáp án.
- Dùng chung mới: `Field` (khung label/hint/lỗi, `TextField` chuyển sang dùng), `TextAreaField`, `SelectField`, `Tabs`, `fieldStyles`; `shared/api/parse.ts` (reader kiểm payload theo đường dẫn). Test bắt được lỗi a11y thật: tên tab đọc thành "Passage 11 câu cần xem" → sửa.
- 35 test FE mới; thử bỏ cập nhật cache sau khi lưu câu / bỏ ẩn theo bộ lọc → đúng test đỏ. M2 xong (trừ M2-05 chạy tay và M2-06 đang hoãn).
- Xong M2-08: S-10 `/imports/new` (`ImportUploadForm`: chọn file → kiểm PDF / ≤ 50 MB ngay (AC1) → pdf.js mở file, lưới thumbnail vẽ lười bằng IntersectionObserver → chọn trang đề / đáp án bằng hai cú bấm trên thumbnail hoặc gõ số (AC2) → đếm trang trực tiếp, > 40 thì khoá nút gửi (AC3) → tên đề gợi ý từ tên file, module mặc định Academic (AC4) → gửi multipart, về `/imports` (AC5)). S-11 `/imports` (`ImportList`: trạng thái, ngày, file, trang, token (AC1); polling 3 s khi còn import chạy, tự dừng (AC2); lỗi theo `failureCode` + nút Thử lại (AC3); nút Review bản nháp tới `/exam-versions/{id}/review` (AC4 — trang làm ở M2-09)). Menu thêm "Import đề"; trang chủ có nút tải đề.
- Thêm `pdfjs-dist` 6.4.299 (kế hoạch ở ADR-0012; ghi vào bảng ADR-0013). Tải lười thành chunk riêng (main bundle 392 kB, pdf.js 430 kB, worker 1,26 MB chỉ tải ở màn upload).
- UI dùng chung mới: `ButtonLink` (+ `buttonStyles.ts`), `RadioGroup`, `Badge`; `formatDateTime`. `apiRequest` nhận `FormData`; `readDomainError()`. `firstInvalidField` trả đúng kiểu field theo danh sách thứ tự.
- 53 test FE mới (logic thuần, flow S-10 / S-11 theo AC, RadioGroup, client). Thử cho polling không dừng / bỏ chặn > 40 trang → đúng test đỏ.
- Chưa kiểm bằng trình duyệt thật (pdf.js bị mock trong test) — cần người dùng mở `/imports/new` với một PDF thật để xem thumbnail.
- Xong M2-07: `POST /api/imports` (multipart `file`, `title`, `module`, `questionPages[from|to]`, `answerPages[from|to]` tuỳ chọn → 201), `GET /api/imports` (mới nhất trước, chỉ của mình), `GET /api/imports/{id}` (cho polling), `POST /api/imports/{id}/retry` (200; chưa lỗi → 409 `import_not_retryable`). `StartImportRequest` kiểm trước PDF (`mimetypes:application/pdf`), ≤ 50 MB (đọc `config/import.php`), khoảng trang hợp lệ; luật ADR-0012 còn lại do `StartImport` kiểm, `InvalidImport` → 422 (`details.pageCount`, `selectedPages`…). Policy `LearnerOwnsRecord` thêm `ImportJob` (đăng ký ở `ImportServiceProvider`). `ImportJobQueryBuilder::listOf()`. 27 HTTP test (upload thật qua qpdf + fixture 5 trang); thử bỏ `->can()` / mapping 422 / đảo thứ tự → đúng test đỏ.
- Quyết định: `ImportResource` gồm id, title, module, `status` (enum `ImportStatus`: `uploaded | extracting | succeeded | failed`, map theo tên state đã lưu — state mới thiếu case thì lỗi ngay, có test phủ mọi state), `fileName`, `questionPages` / `answerPages` (`PageRangeResource`), `failureCode` (enum `ImportFailure`, SPA dịch sang lời dễ hiểu), `examVersionId` (nút Review bản nháp), `inputTokens` / `outputTokens`, `createdAt`. **Không** trả `failure_reason` (chi tiết kỹ thuật, có thể lộ nội bộ). Sinh type TS thêm thư mục `src/Domain/Import/Enums`.
- Danh sách import chưa phân trang (app cá nhân, số import ít); cần thì thêm sau.

### 2026-10-22 (phiên 8 — M2)
- Xong M2-01: bảng `import_jobs` (tên đề, module, `state`, khoảng trang đề / đáp án, `exam_version_id` chỉ index — ADR-0014, `failure_reason`, `ai_model`, `input_tokens`, `output_tokens`) và `source_documents` (1-1 với import, disk / path / tên gốc / size / số trang / sha256). State `ImportJobState`: `Uploaded → Extracting → Succeeded | Failed`, `Failed → Extracting`. VO `Import\ValueObjects\PageRange` (+ `PageRangeCast` lưu hai cột `<prefix>_from/_to`), `ImportJob::selectedPageCount()`. Factory có `withSourceDocument()`, `extracting()`, `succeeded()`, `failed()`. 30 test mới. Migrate dev DB OK. Thêm `PageRange` vào GLOSSARY.
- M2-05 (code xong, chờ chạy tay PDF thật): `config/ai.php` (+ `.env.example`), `Support\Ai\ClaudeClient` (Http facade, header `x-api-key` / `anthropic-version` / `anthropic-beta`; 408/409/429/5xx/529/mất kết nối → `AiUnavailable` cho queue retry, 4xx khác → `Import\Exceptions\AiRequestRejected`), `Support\Ai\ClaudeExamExtractor` (document base64, prompt `resources/prompts/import/extract-reading.v1.md`, structured output JSON schema sinh từ `QuestionType`, kiểm `stop_reason`, ghép các block text, usage gồm cả cache tokens, model thật từ response, log không chứa nội dung). Binding: `testing` hoặc không có key → Mock. `RunExtraction` bắt `AiRequestRejected` → `extraction_error`. `ExtractedExam`: `sections: []` → "không phải đề IELTS Reading". 28 test mới (Http::fake, không gọi API thật).
- Quyết định (theo skill claude-api, cần người dùng xem): model mặc định `claude-opus-5-5`, effort `medium`, `max_tokens` 32000, không streaming (Http facade, timeout 540 s < job 600 s); bật `fallbacks: "default"` (beta `server-side-fallback-2026-07-01`) — tắt bằng `AI_FALLBACKS=false`.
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

- **[M12-01]** Chưa làm, chờ khi có lý do: (1) Action 2 ID nhận tham số trực tiếp thay vì DTO — hiện `ArchiveExam`, `RestoreExam`, `RunExtraction` nhận ID còn 10 Action khác nhận DTO 2 trường, không nhất quán; (2) chuỗi email đặt lại mật khẩu sang `lang/vi.json` (trùng câu hỏi mở về bản địa hoá ở ARCHITECTURE §13).

- **[M8-09] Nhỏ:**
  - ARCHITECTURE liệt kê event `ListeningAudioAttached` (thuộc Listening, chưa làm).
  - `ImportUploadForm` dài 297 dòng. Vùng UI đã tách component, phần còn lại là điều phối form. Hai hàm tạo thông báo lỗi có thể chuyển sang `uploadForm.ts` để unit test.
- Đáp án Cambridge hay có phần tuỳ chọn trong ngoặc ("(the) ozone layer") và dấu "/" giữa các biến thể. `AnswerKey` không hiểu cú pháp này — import (M2) cần tách thành nhiều đáp án chấp nhận.
- DB **dev** còn một user rác `kmurphy@example.com` (id 3) do Claude thử bằng tinker ở M1-08; lệnh xoá bị chặn — người dùng xoá tay nếu muốn: `php artisan tinker --execute 'App\Models\User::query()->whereKey(3)->delete();'`.
- Extract không streaming: nếu đề dài làm request vượt ~10 phút, cần chuyển sang streaming SSE (xem lại sau lần chạy thật).
- Lỗi `InvalidAiResponse` không ghi token đã tốn (AI đã trả lời nhưng sai) — cân nhắc ở M2-05 khi có usage thật.
- `RunExtraction` đọc PDF bằng `path()` của disk (giờ inject `Filesystem\Factory`) — chỉ chạy với disk local; đổi sang S3 phải tải file về trước.
- MySQL không giữ thứ tự key trong cột JSON (`options` đọc ra `{text, label}`). API Resource (M1-08) phải map key tường minh, không trả thẳng mảng.
- Đánh dấu "trường AI không chắc" (SPEC US-12 AC3, M2-09) cần chỗ lưu — chưa có cột; quyết định khi làm `ExtractedExam` (M2-03).
- Test FE nặng nhất (upload chọn trang, review bản nháp) mất ~1,4 s; chỉ chạm timeout 5 s khi chạy 3 bộ test song song — để ý nếu CI chậm.
- `REQUIRED_QUESTION_COUNT = 40` đúng cho Reading và Listening; Writing (M5) không có 40 câu — luật publish phải phân theo `Skill` khi tới đó.
