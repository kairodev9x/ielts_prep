# ADR-0018: Gợi ý luyện tập nằm trong LearnerProfile, đọc passage qua contract của Exam

- Trạng thái: Chấp nhận
- Ngày: 2026-10-27

## Bối cảnh
SPEC US-51 (M7) gợi ý passage để luyện theo từng dạng câu yếu. Gợi ý cần ba nguồn dữ liệu:
- **Dạng câu yếu:** LearnerProfile (ADR-0011).
- **Passage nào có bao nhiêu câu thuộc dạng đó:** Exam.
- **Passage nào vừa làm gần đây:** lịch sử làm bài. LearnerProfile đã lưu lịch sử này trong `question_outcomes` (`question_id`, `occurred_at`) khi nghe `AttemptScored`.

Theo ADR-0014, chỉ một domain được ghép các nguồn này, và phải đi qua Contracts. Deptrac hiện không cho LearnerProfile dùng `ExamPublic`.

## Quyết định
- Gợi ý là việc của **LearnerProfile** (nguyên tắc sản phẩm 4: cá nhân hoá từ dữ liệu làm bài). Reader `PracticeRecommendationReader` nằm trong domain này.
- **Exam** thêm contract `PublishedPassageCatalog`. Contract trả về các passage của phiên bản publish mới nhất của mỗi đề Reading của người học, kèm id và `QuestionType` của từng câu. Contract chỉ đọc và không trả đáp án.
- Lần làm gần nhất của một passage = `occurred_at` mới nhất trong `question_outcomes` của các câu thuộc passage đó. Không cần hỏi Practice.
- Deptrac: layer `LearnerProfile` được dùng thêm `ExamPublic`.

## Hệ quả
- Không có phụ thuộc vòng: Practice → Exam, LearnerProfile → Exam, LearnerProfile ← Practice (qua event). Exam vẫn không biết hai domain kia.
- Chỉ attempt **đã chấm** mới được tính là đã làm; attempt dở dang thì không.
- Một version mới có id câu mới, nên passage của version mới được coi là chưa làm. Chấp nhận được, vì nội dung version mới có thể đã khác.
- Mỗi lần đọc gợi ý thì nạp danh sách passage của mọi đề đã publish của người học. Thư viện cá nhân chỉ vài chục đề nên không cần cache; khi chậm thì xem lại.

## Phương án đã cân nhắc
- **Đặt ở Practice:** Practice biết đề và attempt, nhưng phải đọc điểm yếu từ LearnerProfile, mà LearnerProfile lại nghe event của Practice. Hai domain sẽ phụ thuộc lẫn nhau.
- **Ghép ở tầng App (controller gọi ba reader):** đưa logic xếp hạng vào App, trái với CONVENTIONS (controller không có logic).
- **LearnerProfile tự lưu danh sách passage từ `ExamPublished`:** phải đồng bộ thêm một bản sao dữ liệu Exam. Phức tạp hơn so với một lần đọc qua contract.

## Cập nhật 2026-10-29
Đổi tên cho khớp CONVENTIONS §Contracts: contract đọc tên `…Reader`, có method `read()` và trả DTO `…Snapshot`. Quyết định không đổi.
- `PublishedPassageCatalog::forLearner()` → `PublishedPassageReader::read()`.
- `PublishedPassage` → `PublishedPassageSnapshot`, `PassageQuestion` → `PassageQuestionSnapshot`.
- `EloquentPublishedPassageCatalog` → `EloquentPublishedPassageReader`.
