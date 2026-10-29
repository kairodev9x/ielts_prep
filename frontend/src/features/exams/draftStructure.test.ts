import { describe, expect, it } from 'vitest'
import { type NewGroupValues, validateNewGroup } from '@/features/exams/draftStructure'

const valid: NewGroupValues = {
	questionType: 'true_false_not_given',
	instruction: 'Write TRUE, FALSE or NOT GIVEN.',
	questionCount: '5',
}

describe('validateNewGroup', () => {
	it('accepts a group that fits', () => {
		expect(validateNewGroup(valid, 40)).toEqual({})
		expect(validateNewGroup({ ...valid, questionCount: '5' }, 5)).toEqual({})
	})

	it('requires an instruction', () => {
		expect(validateNewGroup({ ...valid, instruction: '  ' }, 40)).toEqual({
			instruction: 'Vui lòng nhập hướng dẫn của nhóm câu.',
		})
	})

	it.each(['', '0', '-1', '2.5', 'abc'])('refuses %j questions', (questionCount) => {
		expect(validateNewGroup({ ...valid, questionCount }, 40)).toEqual({
			questionCount: 'Số câu là một số nguyên từ 1.',
		})
	})

	it('refuses more questions than the draft can still take', () => {
		expect(validateNewGroup({ ...valid, questionCount: '6' }, 5)).toEqual({
			questionCount: 'Đề chỉ còn thêm được 5 câu (tối đa 40).',
		})
	})
})
