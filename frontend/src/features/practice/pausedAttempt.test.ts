import { describe, expect, it } from 'vitest'
import { isPausedAttemptState, PAUSED_ATTEMPT_STATE } from '@/features/practice/pausedAttempt'

describe('paused attempt state', () => {
	it('recognises only the state the attempt screen leaves with', () => {
		expect(isPausedAttemptState(PAUSED_ATTEMPT_STATE)).toBe(true)
		expect(isPausedAttemptState(null)).toBe(false)
		expect(isPausedAttemptState({ attemptPaused: 'yes' })).toBe(false)
	})
})
