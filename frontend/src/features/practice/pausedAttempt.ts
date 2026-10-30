import { isRecord } from '@/shared/lib/guards'

/**
 * Router state the attempt screen leaves with when a Practice attempt is paused
 * (SPEC US-33 AC1), so the home page can say the answers are kept.
 */
export const PAUSED_ATTEMPT_STATE = { attemptPaused: true } as const

export function isPausedAttemptState(state: unknown): boolean {
	return isRecord(state) && state['attemptPaused'] === true
}
