# ADR-0012: Giới hạn import và chọn khoảng trang

- Trạng thái: Chấp nhận
- Ngày: 2026-10-21

## Bối cảnh
Chi phí Claude API tỉ lệ với số trang gửi lên. Sách Cambridge dài khoảng 150 trang, mỗi đề Reading khoảng 10–15 trang, còn đáp án nằm ở cuối sách.

## Quyết định
- File PDF upload tối đa **50 MB**.
- Người học chọn **khoảng trang đề** (bắt buộc) và **khoảng trang đáp án** (tuỳ chọn) khi import. Hệ thống chỉ gửi các trang đã chọn cho AI.
- Tổng số trang gửi cho AI mỗi lần import tối đa **40 trang**.
- Không có trang đáp án → câu hỏi vẫn được extract, đáp án để trống, người học điền ở màn review (publish bị chặn đến khi đủ đáp án).
- Mỗi `ImportJob` ghi input/output tokens và model đã dùng; màn import hiện các con số này.
- Các giới hạn là config (`config/import.php`), không hardcode.

## Hệ quả
- Cần cắt trang PDF ở backend. Chọn công cụ ở M2-02 (ví dụ binary `qpdf` hoặc package PHP); thêm package phải hỏi trước.
- Frontend cần xem trước PDF để chọn trang (pdf.js), làm ở M2-08.
