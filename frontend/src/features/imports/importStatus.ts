import { type ImportFailure, type ImportJob, type ImportStatus } from '@/types/api/imports'

/** SPEC US-11 AC1 wording. */
export const IMPORT_STATUS_LABELS: Record<ImportStatus, string> = {
  uploaded: 'Đã tải lên',
  extracting: 'Đang extract',
  succeeded: 'Xong',
  failed: 'Lỗi',
}

/** SPEC US-11 AC3: a reason the learner understands, and what to do about it. */
export const IMPORT_FAILURE_MESSAGES: Record<ImportFailure, string> = {
  invalid_ai_response: 'AI chưa đọc được đề từ file này. Thử lại thường sẽ được.',
  invalid_draft:
    'Đề đọc được có chỗ không hợp lệ (ví dụ đáp án dài quá giới hạn từ). Thử lại, hoặc kiểm tra lại khoảng trang đã chọn.',
  unreadable_pdf: 'Không đọc được file PDF. Kiểm tra file rồi tải lên lại.',
  extraction_error: 'Dịch vụ AI đang gặp sự cố. Vui lòng thử lại sau ít phút.',
}

const FALLBACK_FAILURE_MESSAGE = 'Import không thành công. Vui lòng thử lại.'

export function failureMessage(importJob: ImportJob): string {
  return importJob.failureCode === null
    ? FALLBACK_FAILURE_MESSAGE
    : IMPORT_FAILURE_MESSAGES[importJob.failureCode]
}

/** Still waiting for the queue: the list keeps polling. */
export function isImportRunning(importJob: Pick<ImportJob, 'status'>): boolean {
  return importJob.status === 'uploaded' || importJob.status === 'extracting'
}

const numberFormat = new Intl.NumberFormat('vi-VN')

/** "12.345 token", or null before the extraction has run. */
export function formatTokens(importJob: ImportJob): string | null {
  if (importJob.inputTokens === null || importJob.outputTokens === null) {
    return null
  }
  return `${numberFormat.format(importJob.inputTokens + importJob.outputTokens)} token`
}
