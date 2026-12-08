# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## IELTS Prep

App ôn thi IELTS có AI. Điểm khác biệt: **import đề từ PDF** thành đề làm trên web, và dùng lịch sử làm bài để **cá nhân hoá** luyện tập. Side project cá nhân, đồng thời là portfolio — chất lượng code quan trọng ngang tính năng.

## Đọc trước khi làm bất cứ việc gì

1. `PROGRESS.md` — đang ở đâu, task tiếp theo là gì.
2. `PLAN.md` — mô tả và tiêu chí xong của task đó.
3. `SPEC.md` — hành vi người dùng thấy và tiêu chí chấp nhận (AC) của màn hình liên quan.
4. `docs/ARCHITECTURE.md` — domain, ranh giới, luồng nghiệp vụ. Lý do từng quyết định: `docs/adr/`.
5. `docs/CONVENTIONS.md` — cách viết code. **Bắt buộc** đọc trước khi viết code backend hoặc frontend.
6. `docs/GLOSSARY.md` — thuật ngữ. Tên class, bảng, route, biến phải khớp glossary.
7. `backend/CLAUDE.md` hoặc `frontend/CLAUDE.md` — khi làm ở thư mục đó.

Không chắc một quy tắc → hỏi, đừng đoán. Tài liệu mâu thuẫn với code → báo lại, không tự chọn.

## Quy trình mỗi phiên

Người dùng đã cho phép: **làm lần lượt các task theo `PLAN.md`, không cần hỏi trước — chỉ dừng lại hỏi khi có vấn đề** (kết quả khác ADR, phải thêm package/công cụ ngoài kế hoạch, cần quyết định sản phẩm, bị chặn bởi môi trường, hoặc kiểm tra đỏ mà không sửa được trong phạm vi task).

1. Đọc `PROGRESS.md`, lấy task tiếp theo (một task một lần).
2. Code + test cùng lúc. Không có test thì task chưa xong.
3. Chạy `scripts/check.sh` (cùng các bước với CI `.github/workflows/ci.yml`). Phải xanh.
4. Quyết định kiến trúc mới → viết ADR trong `docs/adr/` và nêu rõ khi báo cáo; quyết định lệch ADR đã chấp nhận → dừng lại hỏi.
5. Task xong và xanh → tự rà diff theo mục "Viết như người viết tay", rồi commit lên `main` theo `docs/CONVENTIONS.md` §9 (Conventional Commits tiếng Anh, subject ngắn, body khi cần) và push.
6. Cập nhật `PROGRESS.md` (đã xong gì, vướng gì, task tiếp theo, quyết định kỹ thuật mới) và tick checkbox trong `PLAN.md`, trong commit `docs:` riêng (gộp nhiều task được).
7. Riêng **M1-09** (review reference implementation): luôn dừng lại chờ người dùng review.

## Luật cứng (vi phạm = làm lại)

- **Không làm ngoài phạm vi task.** Thấy chỗ khác cần sửa → ghi vào `PROGRESS.md` mục "Ghi chú", không sửa.
- **Không viết kiểu Laravel CRUD truyền thống.** Không có logic trong controller, không có `app/Models` chung, không Fat Model gọi HTTP/AI. Xem `docs/CONVENTIONS.md`.
- **Ranh giới domain:** domain chỉ dùng `Contracts/` và `Events/` của domain khác, cộng với `Shared`. Không import model của domain khác, không Eloquent relationship chéo domain, không join chéo domain. Chỉ lưu ID.
- **Mọi bản ghi của người học có `learner_id`** và mọi query đọc dữ liệu người học phải lọc theo chủ sở hữu.
- **Phiên bản đề đã publish là bất biến.** Sửa đề = tạo `ExamVersion` mới.
- **AI chỉ gọi qua interface** (`ExamExtractor`, `EssayGrader`). Output AI phải validate thành DTO trước khi vào domain. Test không bao giờ gọi API thật.
- **Prompt nằm trong `backend/resources/prompts/`**, không viết prompt trong code PHP.
- **Không truyền array tự do** vào Action hay ra API — dùng DTO.
- **Không commit** `.env`, khoá API, hay file PDF đề có bản quyền (fixtures thật để trong `backend/tests/Fixtures/private/`, đã gitignore).
- Không thêm package mới mà chưa hỏi.
- Không tắt / hạ level / thêm baseline cho Deptrac, Larastan, ESLint để cho qua. Sửa code.

## Viết như người viết tay

Repo là portfolio: code phải đọc như của một Laravel developer giỏi viết tay. Chi tiết ở `docs/CONVENTIONS.md` §7.1.

- Không mã SPEC/US/AC/S-xx/mã task/§ trong code, comment hay tên test. Truy vết nằm ở `PROGRESS.md` và commit.
- Không docblock kể lại tên class/method; backend không tả UI hay HTTP status.
- Ngắt dòng dài; không nén logic vào một dòng để controller "trông mỏng".
- Trước khi commit, tự rà diff: xoá comment kể lại code; comment còn lại phải trả lời "vì sao"; không có hai comment giống nhau ở hai file.

## Cấu trúc repo

```
CLAUDE.md  SPEC.md  PLAN.md  PROGRESS.md
docs/      ARCHITECTURE.md, CONVENTIONS.md, GLOSSARY.md, adr/
backend/   Laravel 13 — src/Domain, src/Support, src/App (xem ARCHITECTURE)
frontend/  React 19 + TypeScript + Vite
scripts/   check.sh (chạy mọi kiểm tra)
.claude/   settings.json + hooks/ (format, Deptrac, chặn sửa .env)
docker-compose.yml  MySQL 8.0 (port 3307)
```

## Bức tranh tổng thể

Modular monolith (ADR-0001). Backend chia ba lớp: `src/Domain` (nghiệp vụ) ← `src/Support` (adapter: AI, qpdf) ← `src/App` (HTTP, provider, ghép domain với adapter). Domain không bao giờ import `App` hay `Support`; Deptrac (`backend/deptrac.php`) ép điều này.

Năm domain + `Shared`:

```
PDF ──▶ Import ──CreatesExamDraft──▶ Exam (Draft) ──review/sửa──▶ Exam (Published)
                                                                   │
                                          PublishedExamReader ◀────┘
                                                   │
Learner ──làm bài──▶ Practice ──AttemptScored──▶ LearnerProfile
Learner ──nộp bài──▶ Assessment ──EssayGraded──▶ LearnerProfile
```

- Gọi chéo domain = interface trong `Contracts/` của domain chủ, Action implement nó, binding trong `src/App/Providers/<Domain>ServiceProvider`. Báo kết quả = event (`ShouldDispatchAfterCommit`, chỉ mang ID). LearnerProfile chỉ nghe event, không ai gọi vào để ghi.
- Vòng đời (`ImportJob`, `ExamVersion`, `WritingSubmission`, `Attempt`) là state machine tự viết (`Shared\States`, ADR-0015), không so sánh chuỗi status.
- Import PDF và chấm Writing chạy trên queue `database` (queue `ai`); job chỉ mang ID. Không có API key → adapter Mock là binding mặc định (và luôn là binding trong `testing`).
- Response API là Data object (spatie/laravel-data); type TS của SPA sinh từ đó vào `frontend/src/types/api/generated.ts` (ADR-0016). Đổi Resource/Data → chạy `php artisan typescript:transform` và commit file sinh ra; `check.sh` và CI đỏ nếu file lệch.
- Xoá tài khoản do `App\Actions\Account\DeleteAccount` điều phối, gọi `Erase…Of` của từng domain (ADR-0020). Bảng mới có `learner_id` phải được xoá ở đó — có test đọc schema để bắt.

## Yêu cầu môi trường

PHP 8.3+ (kèm extension Laravel cần), Composer 2, Node 24 (theo `frontend/.nvmrc`), Docker, `qpdf` (cắt trang PDF khi import, `sudo apt install qpdf`). Thiếu → dừng và báo người dùng, không tự cài bằng sudo.

## Hook đang bật (`.claude/settings.json`)

- Sửa file → Pint (PHP) / ESLint `--fix` (TS) tự chạy trên file đó.
- Sửa PHP trong `backend/src/` → Deptrac chạy; vi phạm được báo lại ngay, phải sửa code trước khi làm tiếp.
- Ghi vào `.env` bị chặn. Biến môi trường mới → thêm vào `.env.example` và báo người dùng.

## Lệnh

Test backend chạy trên MySQL `ielts_prep_test` của Docker (cấu hình trong `backend/phpunit.xml`, không cần `.env`) → phải `docker compose up -d` trước.

```bash
docker compose up -d                 # MySQL 8.0 tại 127.0.0.1:3307
cd backend && PHP_INI_SCAN_DIR=":$(pwd)/php" php artisan serve  # API; php/uploads.ini nâng giới hạn upload lên 50 MB
cd backend && php artisan queue:work --queue=ai,default  # worker cho import PDF và chấm Writing
cd backend && php artisan schedule:work                  # tự nộp attempt hết giờ
cd frontend && nvm use && npm run dev  # SPA tại :5173 (proxy /api, /sanctum sang :8000); Node 24 theo .nvmrc

scripts/check.sh                     # mọi kiểm tra bên dưới + API types + vite build (giống CI)

# Kiểm tra backend
cd backend && vendor/bin/pint --test && vendor/bin/deptrac analyse && vendor/bin/phpstan analyse --memory-limit=1G && php artisan test
# Kiểm tra frontend
cd frontend && nvm use && npm run format:check && npm run lint && npm run typecheck && npm run test

# Chạy một test
cd backend && php artisan test --filter=PublishExamVersion       # theo tên class / method
cd backend && php artisan test --testsuite=Domain                # Domain | App | Support
cd frontend && npx vitest run src/features/account               # theo đường dẫn file / thư mục
cd frontend && npx vitest run -t "tên test"                      # theo tên test
```

## Ngôn ngữ

- Code, tên, comment, commit: tiếng Anh.
- Trao đổi với người dùng và tài liệu trong `docs/`: tiếng Việt, giữ thuật ngữ kỹ thuật bằng tiếng Anh.
