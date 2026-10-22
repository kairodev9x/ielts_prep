import { type FormErrors } from '@/shared/hooks/useFormState'
import { type Module, type PageRange } from '@/types/api/imports'

/** ADR-0012, mirrored from backend config/import.php. */
export const MAX_FILE_BYTES = 50 * 1024 * 1024
export const MAX_SELECTED_PAGES = 40

export interface UploadValues {
  title: string
  module: Module
  questionFrom: string
  questionTo: string
  answerFrom: string
  answerTo: string
}

export const INITIAL_UPLOAD_VALUES: UploadValues = {
  title: '',
  module: 'academic',
  questionFrom: '',
  questionTo: '',
  answerFrom: '',
  answerTo: '',
}

/** SPEC US-10 AC1: refuse before uploading anything. */
export function validatePdfFile(file: File): string | undefined {
  const looksLikePdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')
  if (!looksLikePdf) {
    return 'Chỉ nhận file PDF.'
  }
  if (file.size > MAX_FILE_BYTES) {
    return 'File lớn hơn 50 MB.'
  }
  return undefined
}

/** SPEC US-10 AC4: "cambridge_18-test_1.pdf" → "cambridge 18 test 1". */
export function suggestTitle(fileName: string): string {
  return fileName
    .replace(/\.pdf$/i, '')
    .replace(/[_\-.]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

/** A whole page number, or null for anything else (empty, 0, 2.5, "abc"). */
function parsePage(value: string): number | null {
  const trimmed = value.trim()
  if (!/^\d+$/.test(trimmed)) return null
  const page = Number(trimmed)
  return page >= 1 ? page : null
}

/** The range typed in two fields, or null while it is incomplete or reversed. */
export function readRange(from: string, to: string): PageRange | null {
  const first = parsePage(from)
  const last = parsePage(to)
  return first !== null && last !== null && last >= first ? { from: first, to: last } : null
}

export function pagesIn(range: PageRange | null): number {
  return range === null ? 0 : range.to - range.from + 1
}

/** SPEC US-10 AC3: question pages plus answer pages, shown live against the limit. */
export function selectedPageCount(values: UploadValues): number {
  return (
    pagesIn(readRange(values.questionFrom, values.questionTo)) +
    pagesIn(readRange(values.answerFrom, values.answerTo))
  )
}

function rangeErrors(
  from: string,
  to: string,
  pageCount: number,
  label: string,
): { from?: string; to?: string } {
  const first = parsePage(from)
  const last = parsePage(to)
  if (first === null) return { from: `Nhập trang bắt đầu của ${label}.` }
  if (last === null) return { to: `Nhập trang kết thúc của ${label}.` }
  if (last < first) return { to: 'Trang kết thúc phải sau trang bắt đầu.' }
  if (last > pageCount) return { to: `File chỉ có ${String(pageCount)} trang.` }
  return {}
}

/** Checks done before sending; the server checks them again (ADR-0012). */
export function validateUpload(values: UploadValues, pageCount: number): FormErrors<UploadValues> {
  const errors: FormErrors<UploadValues> = {}

  if (values.title.trim() === '') {
    errors.title = 'Nhập tên đề.'
  }

  const question = rangeErrors(values.questionFrom, values.questionTo, pageCount, 'trang đề')
  errors.questionFrom = question.from
  errors.questionTo = question.to

  const hasAnswerPages = values.answerFrom.trim() !== '' || values.answerTo.trim() !== ''
  if (hasAnswerPages) {
    const answer = rangeErrors(values.answerFrom, values.answerTo, pageCount, 'trang đáp án')
    errors.answerFrom = answer.from
    errors.answerTo = answer.to

    const questionRange = readRange(values.questionFrom, values.questionTo)
    const answerRange = readRange(values.answerFrom, values.answerTo)
    if (
      answer.from === undefined &&
      answer.to === undefined &&
      questionRange !== null &&
      answerRange !== null &&
      answerRange.from <= questionRange.to &&
      questionRange.from <= answerRange.to
    ) {
      errors.answerFrom = 'Trang đáp án không được trùng trang đề.'
    }
  }

  return errors
}

/**
 * Picking a range on the thumbnails takes two clicks: the first marks one page,
 * the second extends the range to the page clicked (either direction).
 */
export function clickPage(
  anchor: number | null,
  page: number,
): { range: PageRange; anchor: number | null } {
  if (anchor === null) {
    return { range: { from: page, to: page }, anchor: page }
  }
  return { range: { from: Math.min(anchor, page), to: Math.max(anchor, page) }, anchor: null }
}
