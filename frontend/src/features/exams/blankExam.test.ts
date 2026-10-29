import { describe, expect, it } from 'vitest'
import { TITLE_MAX_LENGTH, validateBlankExam } from '@/features/exams/blankExam'

describe('validateBlankExam', () => {
	it('accepts a title', () => {
		expect(validateBlankExam({ title: 'My own test', module: 'academic' })).toEqual({})
	})

	it('requires a title that is not only spaces', () => {
		expect(validateBlankExam({ title: '   ', module: 'academic' })).toEqual({
			title: 'Vui lòng nhập tên đề.',
		})
	})

	it('keeps the title within the limit, spaces around it aside', () => {
		const longest = 'a'.repeat(TITLE_MAX_LENGTH)
		expect(validateBlankExam({ title: ` ${longest} `, module: 'academic' })).toEqual({})
		expect(validateBlankExam({ title: `${longest}a`, module: 'academic' })).toEqual({
			title: 'Tên đề tối đa 255 ký tự.',
		})
	})
})
