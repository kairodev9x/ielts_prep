import { type AttemptMode } from '@/types/api/practice'

/** S-32 filters (SPEC US-34 AC3), kept in the URL so a reload or a shared link keeps them. */
export interface AttemptHistoryFilter {
	examId: number | null
	mode: AttemptMode | null
}

const MODES: readonly AttemptMode[] = ['practice', 'test']

/** Unknown or malformed values are dropped, so a bad link shows everything rather than failing. */
export function readHistoryFilter(params: URLSearchParams): AttemptHistoryFilter {
	const examId = params.get('examId') ?? ''
	const mode = params.get('mode')
	return {
		examId: /^[1-9]\d*$/.test(examId) ? Number(examId) : null,
		mode: MODES.find((known) => known === mode) ?? null,
	}
}

export function historySearchParams(filter: AttemptHistoryFilter): URLSearchParams {
	const params = new URLSearchParams()
	if (filter.examId !== null) params.set('examId', String(filter.examId))
	if (filter.mode !== null) params.set('mode', filter.mode)
	return params
}

/** S-32 already filtered, e.g. "Xem các lần làm" of one exam (SPEC US-23 AC2). */
export function historyPath(filter: AttemptHistoryFilter): string {
	const search = historySearchParams(filter).toString()
	return search === '' ? '/attempts' : `/attempts?${search}`
}

export function isFiltered(filter: AttemptHistoryFilter): boolean {
	return filter.examId !== null || filter.mode !== null
}
