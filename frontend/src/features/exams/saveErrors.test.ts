import { describe, expect, it } from 'vitest'
import { saveErrorMessage } from '@/features/exams/saveErrors'
import { ApiError, ValidationError } from '@/shared/api/errors'

function domainError(status: number, code: string, details: Record<string, unknown> = {}) {
  return new ApiError(status, 'x', { error: { code, message: 'x', details } })
}

describe('saveErrorMessage', () => {
  it('names the questions a shorter word limit would break', () => {
    expect(
      saveErrorMessage(
        domainError(422, 'invalid_answer_key', { questionNumbers: [3, 5] }),
        'group',
      ),
    ).toBe('Giới hạn từ mới ngắn hơn đáp án của câu 3, 5. Sửa các đáp án đó trước.')
  })

  it('explains an answer longer than the word limit', () => {
    expect(
      saveErrorMessage(
        domainError(422, 'invalid_answer_key', { questionNumbers: [3] }),
        'question',
      ),
    ).toBe('Đáp án dài hơn giới hạn từ của nhóm câu. Rút gọn đáp án hoặc sửa hướng dẫn của nhóm.')
  })

  it('points to a new version once the exam is published', () => {
    expect(saveErrorMessage(domainError(409, 'exam_version_already_published'), 'passage')).toBe(
      'Đề đã publish nên không sửa được nữa. Hãy tạo phiên bản mới.',
    )
  })

  it('asks to check the fields on a validation error', () => {
    expect(saveErrorMessage(new ValidationError('x', {}, null), 'question')).toBe(
      'Một số ô chưa hợp lệ. Kiểm tra lại rồi lưu.',
    )
  })
})
