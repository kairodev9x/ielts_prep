# Glossary

Ngôn ngữ nghiệp vụ chung. Tên trong code phải dùng đúng cột **Code**. Thêm thuật ngữ mới → thêm vào đây trước, rồi mới dùng trong code.

## Chung

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `Learner` | Người học | Người dùng app. Về kỹ thuật là `users.id`; trong domain luôn gọi là `learner_id`, không gọi `user_id`. |
| `Module` | Module thi | `Academic` hoặc `GeneralTraining`. Quyết định bảng quy đổi band Reading. |
| `Skill` | Kỹ năng | `Reading`, `Listening`, `Writing`, `Speaking`. |
| `Band` | Band điểm | Điểm IELTS 0–9, bước 0.5. Value object `Band`. |
| `RawScore` | Điểm thô | Số câu đúng (Reading/Listening, tối đa 40). |
| `QuestionType` | Dạng câu hỏi | Enum dùng chung (Shared), xem bảng dưới. Đơn vị để thống kê điểm yếu. |
| `Account` | Tài khoản | Thông tin đăng nhập của người học (tên, email, mật khẩu) — model `User` ở App. Xoá tài khoản = xoá hẳn mọi dữ liệu của người học (ADR-0020). |
| `Erase…Of` | Xoá dữ liệu người học | Action mỗi domain xoá mọi bản ghi của một người học trong domain đó; chỉ `DeleteAccount` gọi. |

## Import

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `ImportJob` | Lượt import | Một lần người học tải một file PDF lên để extract. State: `Uploaded → Extracting → Succeeded \| Failed`; `Failed → Extracting` khi retry. |
| `SourceDocument` | File nguồn | File PDF gốc đã lưu (đường dẫn, số trang, hash). Thuộc `ImportJob`. |
| `PageRange` | Khoảng trang | Value object: trang đầu – trang cuối (đánh số từ 1) mà người học chọn khi import — khoảng trang đề (bắt buộc), khoảng trang đáp án (tuỳ chọn). |
| `Extraction` | Extract | Quá trình AI đọc PDF và trả về cấu trúc đề. Kết quả là DTO `ExtractedExam`, chưa phải đề. |
| `ExamExtractor` | Bộ extract | Interface trong domain Import. Adapter: `ClaudeExamExtractor`, `MockExamExtractor`. |

## Exam

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `Exam` | Đề thi | Một đề trong thư viện riêng của người học (ví dụ "Cambridge 18 – Test 2 – Reading"). Có `Module`. Tên là của đề, không thuộc nội dung phiên bản. |
| `Archive` / `Restore` | Ẩn đề / Hiện lại | Đưa đề ra khỏi thư viện và gợi ý luyện tập mà không xoá gì (`archived_at`, ADR-0021). |
| `ExamVersion` | Phiên bản đề | Nội dung cụ thể của đề. State: `Draft → Published`. Bản đã publish bất biến; sửa = tạo version mới. |
| `Section` | Phần thi | Reading: Passage 1–3. Listening: Part 1–4. Writing: Task 1/2. Chứa nội dung (đoạn văn, audio) và các nhóm câu. |
| `Passage` | Bài đọc | Văn bản của một Section Reading. |
| `QuestionGroup` | Nhóm câu hỏi | Các câu liên tiếp cùng dạng và cùng hướng dẫn (ví dụ "Questions 1–6, TRUE/FALSE/NOT GIVEN"). |
| `Instruction` | Hướng dẫn | Đề bài của nhóm câu, kể cả giới hạn từ ("NO MORE THAN TWO WORDS"). |
| `Question` | Câu hỏi | Một câu có số thứ tự 1–40, thuộc một nhóm. Trong bản nháp, số câu suy ra từ vị trí và được đánh lại khi thêm / xoá câu hoặc nhóm (ADR-0019). |
| `BlankExamDraft` | Đề tự soạn | Bản nháp tạo bằng tay (không từ PDF): đề Reading với 3 passage trống (SPEC US-13). |
| `AnswerKey` | Đáp án | Value object: danh sách đáp án chấp nhận, giới hạn số từ, không phân biệt hoa thường. |
| `WordLimit` | Giới hạn từ | Value object: số từ và/hoặc số tối đa ("ONE WORD AND/OR A NUMBER"). |
| `PublishedPassageSnapshot` | Passage đã publish | Một passage của phiên bản publish mới nhất của một đề, kèm id và dạng từng câu — dữ liệu `PublishedPassageReader` trả cho domain khác (ADR-0018). |

## Practice

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `Attempt` | Lượt làm bài | Một lần người học làm một `ExamVersion` (hoặc một Section). Trỏ tới `exam_version_id`. State: `InProgress → Submitted → Scored`. |
| `AttemptMode` | Chế độ | `Practice` (một section, không giới hạn giờ) hoặc `Test` (full đề, giờ cứng, hết giờ tự nộp). |
| `AttemptHistory` | Lịch sử làm bài | Danh sách attempt đã chấm của người học, mới nhất trước (S-32, SPEC US-34). Attempt dở dang không thuộc lịch sử. |
| `AttemptAnswer` | Câu trả lời | Đáp án người học nhập cho một câu, kèm `is_correct` sau khi chấm. |
| `Deadline` | Hạn nộp | Thời điểm hết giờ của Attempt ở chế độ Test, do server tính. |
| `ScoringPolicy` | Quy tắc chấm | Strategy chấm một nhóm câu theo `QuestionType` (ADR-0005); "Choose TWO" tính chữ không theo thứ tự. |
| `BandConverter` | Bảng quy đổi | Quy đổi `RawScore` → `Band` theo `Module` và `Skill`. |

## Assessment

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `WritingSubmission` | Bài viết nộp | Bài Writing người học nộp để chấm. State: `Submitted → Grading → Graded \| Failed`. |
| `WritingCriterion` | Tiêu chí Writing | `TaskResponse` (Task 1: `TaskAchievement`), `CoherenceCohesion`, `LexicalResource`, `GrammaticalRange`. |
| `CriterionScore` | Điểm tiêu chí | Band + nhận xét cho một tiêu chí. |
| `EssayGrader` | Bộ chấm | Interface trong domain Assessment. Adapter: `ClaudeEssayGrader`, `MockEssayGrader`. |

## LearnerProfile

| Code | Tiếng Việt | Định nghĩa |
| --- | --- | --- |
| `LearnerProfile` | Hồ sơ người học | Tổng hợp năng lực của một người học. |
| `QuestionTypeMastery` | Mức thành thạo dạng câu | Chỉ số 0–1 của một người học với một `QuestionType`, kèm số mẫu. |
| `CriterionMastery` | Mức thành thạo tiêu chí | Như trên nhưng cho `WritingCriterion`. |
| `Weakness` | Điểm yếu | Dạng câu / tiêu chí có mastery dưới ngưỡng và đủ số mẫu. |
| `PracticeRecommendation` | Gợi ý luyện tập | Một dạng câu yếu kèm các passage nên luyện cho dạng đó (SPEC US-51). |
| `RecommendedPassage` | Passage gợi ý | Một passage trong gợi ý: số câu thuộc dạng yếu và lần làm gần nhất. |

## QuestionType (Reading, MVP)

| Code | Tên trong đề |
| --- | --- |
| `TrueFalseNotGiven` | TRUE / FALSE / NOT GIVEN |
| `YesNoNotGiven` | YES / NO / NOT GIVEN |
| `MultipleChoice` | Multiple choice (một đáp án) |
| `MultipleChoiceMulti` | Multiple choice (chọn nhiều đáp án) |
| `MatchingHeadings` | Matching headings |
| `MatchingInformation` | Matching information (đoạn nào chứa thông tin) |
| `MatchingFeatures` | Matching features |
| `MatchingSentenceEndings` | Matching sentence endings |
| `SentenceCompletion` | Sentence completion |
| `SummaryCompletion` | Summary / note / table / flow-chart completion (điền từ trong bài) |
| `SummaryCompletionFromList` | Summary completion chọn từ danh sách |
| `DiagramLabelCompletion` | Diagram label completion |
| `ShortAnswer` | Short-answer questions |
