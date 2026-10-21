# ADR-0008: AI sau interface, output validate thành DTO, prompt là file

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Extract đề và chấm Writing dùng Claude API. Output LLM không đáng tin tuyệt đối; test không được gọi API thật; model và prompt sẽ thay đổi thường xuyên.

## Quyết định
- Interface nằm trong domain dùng nó: `Domain\Import\Extraction\ExamExtractor`, `Domain\Assessment\Grading\EssayGrader`.
- Adapter ở `Support\Ai`: `ClaudeExamExtractor`, `ClaudeEssayGrader` (dùng chung `ClaudeClient` gọi API qua `Http` facade, không SDK ngoài), và `MockExamExtractor`, `MockEssayGrader` đọc fixture.
- Binding trong provider của `App`: môi trường `testing` hoặc không có `ANTHROPIC_API_KEY` → Mock.
- Model, max tokens, timeout trong `config/ai.php` đọc từ env (`AI_EXTRACT_MODEL`, `AI_GRADE_MODEL`…).
- Prompt là file `backend/resources/prompts/<domain>/<name>.v<N>.md`; adapter ghi prompt version vào kết quả.
- Output JSON → validate đầy đủ → DTO (`ExtractedExam`, `GradingResult`). Lỗi validate = lỗi extract/chấm (state `Failed`), không để dữ liệu sai vào domain.
- Ghi lại usage (input/output tokens, model, thời gian) cho mỗi lần gọi.

## Hệ quả
- Đổi model hoặc prompt không đụng domain.
- Có bộ eval (`eval:extraction`) để so sánh prompt/model trước khi đổi.
- Khi xây adapter Claude (M2-05), kiểm tra docs Anthropic hiện hành về input PDF (giới hạn trang, dung lượng) và structured output.
