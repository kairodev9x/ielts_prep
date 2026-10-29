# SPEC — IELTS Prep MVP

Hành vi người dùng thấy được của MVP (Reading + Writing Task 2). Mỗi mục có tiêu chí chấp nhận (AC) để viết test và để review. Kiến trúc xem `docs/ARCHITECTURE.md`; thuật ngữ xem `docs/GLOSSARY.md`.

Quy ước: **US** = user story, **AC** = tiêu chí chấp nhận. Mã màn hình (S-xx) dùng trong `PLAN.md`.

---

## 1. Tài khoản

**US-01** Là người học, tôi đăng ký / đăng nhập bằng email + mật khẩu để có thư viện đề riêng.

- AC1: Đăng ký cần tên, email (duy nhất), mật khẩu ≥ 8 ký tự, nhập lại mật khẩu khớp.
- AC2: Đăng nhập sai → thông báo chung "Email hoặc mật khẩu không đúng" (không nói trường nào sai).
- AC3: Chưa đăng nhập vào trang bất kỳ (trừ login/register) → chuyển tới login, đăng nhập xong quay lại trang cũ.
- AC4: Đăng xuất xoá phiên; nút back của trình duyệt không xem lại được dữ liệu.

**US-02** Tôi sửa thông tin cá nhân và đổi mật khẩu. *(Sau MVP — M10)*

- AC1: Header có link **Tài khoản** mở S-03. S-03 có hai form riêng, mỗi form một nút Lưu:
  - Thông tin: tên (bắt buộc), email (bắt buộc, duy nhất).
  - Đổi mật khẩu: mật khẩu hiện tại, mật khẩu mới ≥ 8 ký tự, nhập lại mật khẩu mới.
- AC2: Lưu thành công → thông báo ngay trong form; tên mới hiện ngay ở header. Form đổi mật khẩu được xoá trắng.
- AC3: Mật khẩu hiện tại sai → báo lỗi ở đúng trường đó, không đổi gì. Đổi mật khẩu xong vẫn ở trong phiên hiện tại.

**US-03** Tôi quên mật khẩu và đặt lại qua email. *(Sau MVP — M10)*

- AC1: S-01 có link **Quên mật khẩu?** mở S-04: nhập email. Gửi xong luôn hiện cùng một thông báo "Nếu email này có tài khoản, link đặt lại đã được gửi", để không lộ email nào có tài khoản.
- AC2: Link trong email mở S-05 (`/reset-password?token=…&email=…`): nhập mật khẩu mới ≥ 8 ký tự và nhập lại. Thành công → về S-01 kèm thông báo đăng nhập bằng mật khẩu mới.
- AC3: Link sai, đã dùng hoặc quá 60 phút → báo link không còn hiệu lực, kèm link về S-04 để xin link mới.
- AC4: Email viết bằng tiếng Việt. Môi trường dev không gửi mail thật: email được ghi vào log (`MAIL_MAILER=log`).

**US-04** Tôi xoá tài khoản và toàn bộ dữ liệu của mình. *(Sau MVP — M10)*

- AC1: S-03 có vùng **Xoá tài khoản**: nhập mật khẩu hiện tại rồi xác nhận trong hộp thoại nêu rõ những gì sẽ mất (đề, import và file PDF, bài làm, bài viết, thống kê). Không khôi phục được.
- AC2: Mật khẩu sai → báo lỗi, không xoá gì.
- AC3: Xoá xong → phiên kết thúc, về S-01 kèm thông báo. Mọi dữ liệu của người học bị xoá hẳn, kể cả file PDF đã tải lên (ADR-0020); email đó đăng ký lại được.

Màn hình: **S-01 Đăng nhập**, **S-02 Đăng ký**, **S-03 Tài khoản**, **S-04 Quên mật khẩu**, **S-05 Đặt lại mật khẩu**.

---

## 2. Import đề Reading từ PDF

**US-10** Tôi tải PDF đề Reading lên và chọn trang đề, trang đáp án để hệ thống dựng thành đề.

- AC1: Chỉ nhận file PDF ≤ 50 MB. Sai định dạng hoặc quá lớn → báo lỗi trước khi upload xong.
- AC2: Sau khi chọn file, tôi xem thumbnail các trang và chọn **khoảng trang đề** (bắt buộc) và **khoảng trang đáp án** (tuỳ chọn).
- AC3: Tổng số trang chọn > 40 → không cho gửi, hiện giới hạn.
- AC4: Tôi đặt tên đề (gợi ý từ tên file) và chọn module Academic / General Training (mặc định Academic).
- AC5: Gửi xong → chuyển tới S-11 với trạng thái "Đang xử lý".

**US-11** Tôi theo dõi trạng thái các lần import và retry khi lỗi.

- AC1: Danh sách import mới nhất ở trên: tên, ngày, trạng thái (Đã tải lên / Đang extract / Xong / Lỗi), số token đã dùng.
- AC2: Trạng thái tự cập nhật (polling ~3 giây) khi còn import đang chạy; dừng polling khi hết.
- AC3: Import lỗi hiện lý do dễ hiểu và nút **Thử lại**. Retry không bắt upload lại file.
- AC4: Import xong có nút **Review bản nháp** dẫn tới S-12.
- AC5 *(M11)*: Import **Lỗi** có nút **Xoá** (có hộp xác nhận). Xoá cả file PDF đã lưu. Import đang chạy hoặc đã xong thì không xoá được: nút không hiện, API trả 409.

**US-12** Tôi review và sửa bản nháp trước khi publish.

- AC1: Bố cục hai cột: trái là passage của section đang chọn, phải là các nhóm câu hỏi của section đó. Chuyển section bằng tab Passage 1/2/3.
- AC2: Sửa được: nội dung passage, hướng dẫn nhóm, dạng câu (`QuestionType`), nội dung câu, các lựa chọn, đáp án chấp nhận (nhiều giá trị), giới hạn từ.
- AC3: Câu thiếu đáp án hoặc trường AI không chắc được đánh dấu nổi bật; có bộ lọc "chỉ hiện câu cần xem".
- AC4: Thay đổi lưu tự động (hoặc nút Lưu rõ ràng) và không mất khi tải lại trang.
- AC5: **Publish** bị chặn khi còn câu thiếu đáp án hoặc tổng số câu ≠ 40; hiện danh sách vấn đề.
- AC6: Publish xong, đề xuất hiện trong thư viện (S-20) và không sửa được nữa. Muốn sửa → nút **Tạo phiên bản mới** tạo bản nháp mới; lịch sử làm bài cũ giữ nguyên.
- AC7 *(M8)*: Mọi bản nháp (import hay tự soạn) sửa được cấu trúc:
  - Thêm nhóm câu vào cuối một passage: dạng câu, hướng dẫn, số câu (1–40). Hệ thống tạo sẵn ngần ấy câu trống, chưa có đáp án (được đánh dấu "cần xem").
  - Thêm một câu vào cuối một nhóm.
  - Xoá một câu, hoặc xoá cả nhóm cùng các câu của nó. Có hộp xác nhận.
  - Số câu luôn được đánh lại liên tục 1..N theo thứ tự passage → nhóm → câu (ADR-0019).
  - Bản nháp không được vượt quá 40 câu.
  - Không thêm / xoá passage, không đổi thứ tự nhóm hay câu.
- AC8 *(M8)*: **Publish** còn bị chặn khi có passage hoặc nhóm câu không có câu nào.

**US-13** Tôi tự soạn một đề Reading bằng tay, không cần PDF. *(Sau MVP — M8)*

- AC1: Thư viện đề (S-20) có nút **Soạn đề mới**, mở S-13: nhập tên đề (bắt buộc, tối đa 255 ký tự) và module (Academic / General Training).
- AC2: Tạo xong mở S-12 với bản nháp Reading có sẵn 3 passage trống (đề thật luôn có 3 phần). Không thêm / xoá passage.
- AC3: Soạn trên S-12 giống một bản nháp import: sửa passage, nhóm, câu (US-12 AC2) và thêm / xoá nhóm, câu (US-12 AC7). Publish theo cùng luật (US-12 AC5, AC8).

Màn hình: **S-10 Upload**, **S-11 Danh sách import**, **S-12 Review bản nháp**., **S-13 Soạn đề mới**.

---

## 3. Thư viện đề

**US-20** Tôi xem các đề của mình và bắt đầu làm bài.

- AC1: Chỉ thấy đề của mình. Mỗi đề: tên, module, số lần đã làm, band gần nhất, trạng thái (Bản nháp / Đã publish).
- AC2: Đề bản nháp chỉ có nút Review; đề đã publish có **Luyện tập** (chọn passage) và **Thi thử**.
- AC3: Có attempt dở dang của đề → hiện **Tiếp tục**.

**US-21** Tôi đổi tên đề. *(Sau MVP — M11)*

- AC1: Mỗi đề trong S-20 có **Đổi tên**: tên bắt buộc, tối đa 255 ký tự.
- AC2: Tên là của đề, không phải nội dung phiên bản: đổi tên được cả đề đã publish, và tên mới hiện ở mọi nơi (thư viện, lịch sử làm bài, gợi ý luyện tập).

**US-22** Tôi ẩn đề không dùng nữa và hiện lại khi cần. *(Sau MVP — M11)*

- AC1: **Ẩn đề** (có hộp xác nhận) → đề rời danh sách chính của S-20 và không còn trong gợi ý luyện tập (US-51). Lịch sử làm bài, band và thống kê giữ nguyên.
- AC2: S-20 có mục **Đề đã ẩn (N)** liệt kê các đề đã ẩn, mỗi đề có **Hiện lại**.
- AC3: Không có xoá vĩnh viễn từng đề; dữ liệu chỉ mất khi xoá tài khoản (ADR-0021).

**US-23** Tôi xem lại nội dung đề đã publish và các lần đã làm đề đó. *(Sau MVP — M9)*

- AC1: Đề đã publish có **Xem đề**: mở S-12 chỉ đọc của phiên bản publish mới nhất. Từ đó bấm **Tạo phiên bản mới** để sửa (đề đang có bản nháp thì mở bản nháp đó — US-12 AC6).
- AC2: Đề đã làm ít nhất một lần có **Xem các lần làm**: mở S-32 đã lọc theo đề đó.

Màn hình: **S-20 Thư viện đề**.

---

## 4. Làm bài Reading

**US-30** Chế độ Luyện tập: tôi làm một passage, không giới hạn giờ.

- AC1: Bố cục hai cột như đề thật: passage trái (cuộn riêng), câu hỏi phải (cuộn riêng).
- AC2: Ô trả lời đúng dạng câu: radio (TFNG/YNNG, MC một đáp án), checkbox (MC nhiều đáp án), dropdown (matching), ô nhập text (completion, short answer) có hiển thị giới hạn từ.
- AC3: Câu trả lời tự lưu (debounce ~1 giây). Đóng tab rồi mở lại → còn nguyên câu trả lời.
- AC4: Thanh điều hướng số câu, câu đã trả lời được tô khác.
- AC5: Nộp bài có hộp xác nhận, nêu số câu chưa trả lời.

**US-31** Chế độ Thi thử: tôi làm full đề 60 phút.

- AC1: Đồng hồ đếm ngược theo deadline của server; tải lại trang không reset giờ.
- AC2: Còn 10 phút và 1 phút → nhắc nhở không chặn thao tác.
- AC3: Hết giờ → tự nộp, chuyển sang trang kết quả. Câu trả lời sau deadline không được tính.
- AC4: Rời trang khi đang thi → trình duyệt hỏi xác nhận.

**US-32** Tôi xem kết quả ngay sau khi nộp.

- AC1: Điểm thô x/40 (hoặc x/số câu của passage ở chế độ luyện tập) và band (chỉ chế độ Thi thử, theo bảng của module).
- AC2: Từng câu: câu trả lời của tôi, đúng/sai, các đáp án chấp nhận, dạng câu.
- AC3: Tóm tắt đúng/sai theo dạng câu của lần này.

**US-33** Ở chế độ Luyện tập, tôi tạm dừng bài và làm tiếp sau. *(Sau MVP — M11)*

- AC1: Màn làm bài chế độ Luyện tập có nút **Tạm dừng**: lưu ngay các câu chưa kịp tự lưu rồi về trang chủ, kèm thông báo đã lưu bài.
- AC2: Bài tạm dừng vẫn là attempt dở dang: **Tiếp tục** ở trang chủ và thư viện (US-20 AC3) mở lại đúng chỗ, còn nguyên câu trả lời.
- AC3: Lưu thất bại → ở lại màn làm bài và báo lỗi, không mất câu trả lời.
- AC4: Chế độ Thi thử không có Tạm dừng: giờ chạy theo deadline của server (US-31).

**US-34** Tôi xem lại các bài Reading đã làm. *(Sau MVP — M9)*

- AC1: Menu có **Lịch sử làm bài** mở S-32: các attempt đã chấm, mới nhất trước. Mỗi dòng: tên đề, chế độ (Luyện tập · Passage N kèm tiêu đề nếu có / Thi thử), điểm x/y, band (chỉ Thi thử), thời điểm nộp.
- AC2: Bấm một dòng → S-31 kết quả của lần đó.
- AC3: Lọc theo đề và theo chế độ; bộ lọc nằm trên URL (mở lại / chia sẻ link giữ nguyên bộ lọc).
- AC4: Mỗi trang 20 dòng, có nút **Xem thêm**.
- AC5: Attempt dở dang không nằm trong lịch sử (đã có ở trang chủ và thư viện). Đề đã ẩn vẫn hiện trong lịch sử.

Màn hình: **S-30 Làm bài**, **S-31 Kết quả**, **S-32 Lịch sử làm bài**.

---

## 5. Writing Task 2

**US-40** Tôi nộp bài Writing Task 2 để AI chấm.

- AC1: Nhập đề bài (prompt) và bài viết. Đếm từ trực tiếp; dưới 250 từ → cảnh báo nhưng vẫn cho nộp.
- AC2: Tuỳ chọn bật đồng hồ 40 phút (chỉ hiển thị, không tự nộp).
- AC3: Bản nháp bài viết lưu cục bộ, không mất khi tải lại trang.
- AC4: Nộp xong → trạng thái "Đang chấm", tự cập nhật; lỗi → lý do + **Chấm lại**.

**US-41** Tôi xem kết quả chấm.

- AC1: Band tổng và band từng tiêu chí: Task Response, Coherence & Cohesion, Lexical Resource, Grammatical Range & Accuracy.
- AC2: Mỗi tiêu chí có nhận xét và các lỗi cụ thể trích từ bài (câu gốc → gợi ý sửa).
- AC3: Hiện ghi chú rằng điểm do AI ước lượng, không phải điểm chính thức.

**US-42** Tôi xem lịch sử bài viết: ngày, đề bài rút gọn, band tổng, xu hướng theo thời gian.

Màn hình: **S-40 Viết bài**, **S-41 Kết quả chấm**, **S-42 Lịch sử Writing**.

---

## 6. Thống kê và điểm yếu

**US-50** Tôi biết mình yếu dạng câu nào để luyện.

- AC1: Bảng hoặc biểu đồ mastery theo từng dạng câu Reading: % đúng trên 20 câu gần nhất, số mẫu.
- AC2: Dạng câu có < 8 mẫu hiện "chưa đủ dữ liệu", không bị coi là điểm yếu.
- AC3: Danh sách điểm yếu (theo ADR-0011), sắp từ yếu nhất.
- AC4: Biểu đồ band Reading (chế độ Thi thử) và band Writing theo thời gian.
- AC5: Band trung bình theo tiêu chí Writing trên 5 bài gần nhất, đánh dấu tiêu chí yếu.

**US-51** Với mỗi điểm yếu Reading, tôi được gợi ý passage cụ thể để luyện và bắt đầu ngay. *(Sau MVP — M7)*

- AC1: Mỗi dạng câu yếu (theo US-50 AC3, tối đa 3 dạng yếu nhất) có tối đa 3 passage gợi ý, lấy từ phiên bản đã publish mới nhất của các đề của tôi; passage phải có ít nhất 1 câu thuộc dạng đó.
- AC2: Thứ tự gợi ý: passage chưa làm trong 7 ngày gần đây đứng trước; cùng nhóm thì passage có nhiều câu dạng đó hơn đứng trước; rồi passage làm lâu hơn (chưa làm lần nào) đứng trước.
- AC3: Mỗi gợi ý hiện tên đề, "Passage N" (kèm tiêu đề nếu có), số câu thuộc dạng đó và lần làm gần nhất ("Chưa làm" hoặc ngày). Nút **Luyện passage này** bắt đầu attempt Luyện tập trên passage đó và mở trang làm bài; đề đang có attempt dở dang thì mở tiếp attempt đó (như US-20 AC3).
- AC4: Dạng câu yếu không có passage phù hợp → báo chưa có đề nào có dạng câu này, kèm link import đề.
- AC5: S-50 hiện đủ gợi ý; S-00 Trang chủ hiện gợi ý đầu tiên của mỗi dạng yếu. Chưa có điểm yếu Reading → không hiện phần này.

Màn hình: **S-50 Thống kê**.

---

## 7. Trang chủ

**US-60** Vào app tôi thấy ngay việc nên làm.

- AC1: Attempt dở dang (nút Tiếp tục), import đang chạy hoặc vừa xong, tối đa 3 điểm yếu nổi bật.
- AC2: Người mới (chưa có đề) thấy hướng dẫn bắt đầu bằng import PDF.

Màn hình: **S-00 Trang chủ**.

---

## 8. Yêu cầu chung

- **Quyền riêng tư:** truy cập đề, import, attempt, bài viết của người khác → 404.
- **Lỗi:** mọi màn có trạng thái loading, rỗng và lỗi; lỗi mạng khi autosave hiện báo nhẹ và tự thử lại.
- **Ngôn ngữ giao diện:** tiếng Việt; nội dung đề giữ nguyên tiếng Anh.
- **Thiết bị:** desktop là chính (≥ 1280px). Tablet/mobile chỉ cần không vỡ bố cục; làm bài trên mobile không nằm trong MVP.
- **Hiệu năng:** autosave phản hồi < 300 ms ở môi trường dev; trang làm bài tải < 2 giây với đề 40 câu.
- **Chi phí AI:** endpoint gọi AI có rate limit theo người học (ví dụ 10 import/ngày, 20 bài chấm/ngày; giá trị nằm trong config).
