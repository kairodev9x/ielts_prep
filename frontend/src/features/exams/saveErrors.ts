import { describeError, readDomainError, ValidationError } from '@/shared/api/errors'

function questionNumbers(details: Readonly<Record<string, unknown>>): string {
  const numbers = details['questionNumbers']
  return Array.isArray(numbers) ? numbers.join(', ') : ''
}

/** Why a save of a draft block was refused, in the learner's words. */
export function saveErrorMessage(error: unknown, block: 'passage' | 'group' | 'question'): string {
  const domainError = readDomainError(error)
  if (domainError?.code === 'exam_version_already_published') {
    return 'Đề đã publish nên không sửa được nữa. Hãy tạo phiên bản mới.'
  }
  if (domainError?.code === 'invalid_answer_key') {
    return block === 'group'
      ? `Giới hạn từ mới ngắn hơn đáp án của câu ${questionNumbers(domainError.details)}. Sửa các đáp án đó trước.`
      : 'Đáp án dài hơn giới hạn từ của nhóm câu. Rút gọn đáp án hoặc sửa hướng dẫn của nhóm.'
  }
  if (error instanceof ValidationError) {
    return 'Một số ô chưa hợp lệ. Kiểm tra lại rồi lưu.'
  }
  return describeError(error)
}
