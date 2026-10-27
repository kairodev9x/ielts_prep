import { type GradingFailure, type WritingStatus } from '@/types/api/writing'

/** SPEC US-40 AC1: below this the screen warns, but the essay can still be sent. */
export const MIN_WORDS = 250

/** SPEC US-40 AC2: the optional timer, display only. */
export const WRITING_MINUTES = 40

/** Words are runs of non-space characters, as the server counts them (SubmitEssay). */
export function countWords(text: string): number {
  const trimmed = text.trim()
  return trimmed === '' ? 0 : trimmed.split(/\s+/u).length
}

export const WRITING_STATUS_LABELS: Record<WritingStatus, string> = {
  submitted: 'Đang chờ chấm',
  grading: 'Đang chấm',
  graded: 'Đã chấm',
  failed: 'Lỗi',
}

export function isGradingPending(status: WritingStatus): boolean {
  return status === 'submitted' || status === 'grading'
}

/** SPEC US-40 AC4: a reason the learner understands. */
export const GRADING_FAILURE_MESSAGES: Record<GradingFailure, string> = {
  invalid_ai_response: 'AI chưa trả về kết quả chấm hợp lệ. Chấm lại thường sẽ được.',
  grading_error: 'Dịch vụ AI đang gặp sự cố. Vui lòng chấm lại sau ít phút.',
}

/** "6.5", always with one decimal as IELTS prints bands. */
export function formatBand(band: number): string {
  return band.toFixed(1)
}
