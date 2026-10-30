import { describe, expect, it } from 'vitest'
import {
	historyPath,
	isFiltered,
	readHistoryFilter,
} from '@/features/practice/attemptHistoryFilter'

describe('attempt history filter', () => {
	it('reads an exam and a mode from the URL', () => {
		expect(readHistoryFilter(new URLSearchParams('examId=12&mode=test'))).toEqual({
			examId: 12,
			mode: 'test',
		})
	})

	it('drops values it does not know', () => {
		expect(readHistoryFilter(new URLSearchParams('examId=0&mode=drill'))).toEqual({
			examId: null,
			mode: null,
		})
		expect(readHistoryFilter(new URLSearchParams('examId=1.5'))).toEqual({
			examId: null,
			mode: null,
		})
		expect(readHistoryFilter(new URLSearchParams('examId=abc'))).toEqual({
			examId: null,
			mode: null,
		})
	})

	it('writes only the filters that are set', () => {
		expect(historyPath({ examId: null, mode: null })).toBe('/attempts')
		expect(historyPath({ examId: 12, mode: null })).toBe('/attempts?examId=12')
		expect(historyPath({ examId: 12, mode: 'practice' })).toBe('/attempts?examId=12&mode=practice')
	})

	it('knows when a filter is on', () => {
		expect(isFiltered({ examId: null, mode: null })).toBe(false)
		expect(isFiltered({ examId: null, mode: 'test' })).toBe(true)
	})
})
