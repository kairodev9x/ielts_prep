import { describe, expect, it } from 'vitest'
import {
  clickPage,
  INITIAL_UPLOAD_VALUES,
  MAX_FILE_BYTES,
  readRange,
  selectedPageCount,
  suggestTitle,
  type UploadValues,
  validatePdfFile,
  validateUpload,
} from '@/features/imports/uploadForm'

function pdf(name = 'test.pdf', size = 1024, type = 'application/pdf'): File {
  const file = new File(['%PDF'], name, { type })
  Object.defineProperty(file, 'size', { value: size })
  return file
}

function values(overrides: Partial<UploadValues> = {}): UploadValues {
  return {
    ...INITIAL_UPLOAD_VALUES,
    title: 'Cambridge 18',
    questionFrom: '1',
    questionTo: '14',
    ...overrides,
  }
}

describe('validatePdfFile', () => {
  it('accepts a PDF up to 50 MB', () => {
    expect(validatePdfFile(pdf('a.pdf', MAX_FILE_BYTES))).toBeUndefined()
  })

  it('accepts a .pdf name when the browser gives no type', () => {
    expect(validatePdfFile(pdf('A.PDF', 10, ''))).toBeUndefined()
  })

  it('rejects other files', () => {
    expect(validatePdfFile(pdf('notes.docx', 10, 'application/msword'))).toBe('Chỉ nhận file PDF.')
  })

  it('rejects a file over 50 MB', () => {
    expect(validatePdfFile(pdf('a.pdf', MAX_FILE_BYTES + 1))).toBe('File lớn hơn 50 MB.')
  })
})

describe('suggestTitle', () => {
  it.each([
    ['cambridge_18-test_1.pdf', 'cambridge 18 test 1'],
    ['Cambridge IELTS 18.PDF', 'Cambridge IELTS 18'],
    ['  spaced   name .pdf', 'spaced name'],
  ])('%s → %s', (fileName, title) => {
    expect(suggestTitle(fileName)).toBe(title)
  })
})

describe('readRange', () => {
  it('reads a complete range', () => {
    expect(readRange('3', '7')).toEqual({ from: 3, to: 7 })
  })

  it.each([
    ['', '7'],
    ['0', '7'],
    ['2.5', '7'],
    ['8', '7'],
    ['abc', '7'],
  ])('is null for %s–%s', (from, to) => {
    expect(readRange(from, to)).toBeNull()
  })
})

describe('selectedPageCount', () => {
  it('adds question and answer pages', () => {
    expect(selectedPageCount(values({ answerFrom: '20', answerTo: '21' }))).toBe(16)
  })

  it('ignores an incomplete answer range', () => {
    expect(selectedPageCount(values({ answerFrom: '20' }))).toBe(14)
  })
})

describe('validateUpload', () => {
  const noErrors = {
    title: undefined,
    questionFrom: undefined,
    questionTo: undefined,
  }

  it('accepts question pages without answer pages', () => {
    expect(validateUpload(values(), 40)).toEqual(noErrors)
  })

  it('requires a title', () => {
    expect(validateUpload(values({ title: '  ' }), 40).title).toBe('Nhập tên đề.')
  })

  it('requires the question pages', () => {
    expect(validateUpload(values({ questionFrom: '' }), 40).questionFrom).toBe(
      'Nhập trang bắt đầu của trang đề.',
    )
  })

  it('rejects a range ending before it starts', () => {
    expect(validateUpload(values({ questionFrom: '9', questionTo: '3' }), 40).questionTo).toBe(
      'Trang kết thúc phải sau trang bắt đầu.',
    )
  })

  it('rejects pages past the end of the file', () => {
    expect(validateUpload(values({ questionTo: '41' }), 40).questionTo).toBe(
      'File chỉ có 40 trang.',
    )
  })

  it('requires both ends of the answer pages once one is typed', () => {
    expect(validateUpload(values({ answerFrom: '20' }), 40).answerTo).toBe(
      'Nhập trang kết thúc của trang đáp án.',
    )
  })

  it('rejects answer pages overlapping the question pages', () => {
    expect(validateUpload(values({ answerFrom: '14', answerTo: '15' }), 40).answerFrom).toBe(
      'Trang đáp án không được trùng trang đề.',
    )
  })
})

describe('clickPage', () => {
  it('marks a single page on the first click', () => {
    expect(clickPage(null, 5)).toEqual({ range: { from: 5, to: 5 }, anchor: 5 })
  })

  it('extends the range on the second click, in either direction', () => {
    expect(clickPage(5, 9)).toEqual({ range: { from: 5, to: 9 }, anchor: null })
    expect(clickPage(5, 2)).toEqual({ range: { from: 2, to: 5 }, anchor: null })
  })
})
