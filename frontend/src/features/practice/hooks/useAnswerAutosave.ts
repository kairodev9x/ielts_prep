import { useCallback, useEffect, useRef, useState } from 'react'
import { saveAnswer } from '@/features/practice/api/practiceApi'
import { ApiError, NetworkError, readDomainError } from '@/shared/api/errors'
import { type SavedAnswer } from '@/types/api/practice'

/** SPEC US-30 AC3: an answer is saved this long after the learner stops changing it. */
export const AUTOSAVE_DELAY_MS = 1000

export type SaveStatus = 'idle' | 'saving' | 'saved' | 'retrying' | 'error'

/** SPEC §8: a save lost to the network or the server is tried again, more slowly each time. */
export const RETRY_DELAYS_MS = [2000, 5000, 10000] as const

function isTemporary(error: unknown): boolean {
	return (
		error instanceof NetworkError ||
		(error instanceof ApiError && (error.status >= 500 || error.status === 429))
	)
}

/** The server will not take more answers: submitted, or past the deadline. */
const CLOSED_CODES = new Set(['attempt_not_in_progress', 'attempt_deadline_passed'])

/**
 * Answers of one attempt, kept locally and saved per question after a pause. Saves of
 * the same question are chained, so the last answer typed is the last one stored.
 */
export function useAnswerAutosave(
	attemptId: number,
	savedAnswers: readonly SavedAnswer[],
	onClosed: () => void,
) {
	const [answers, setAnswers] = useState(
		() =>
			new Map(
				savedAnswers.flatMap((saved) =>
					saved.answer === null ? [] : [[saved.questionId, saved.answer] as const],
				),
			),
	)
	const [status, setStatus] = useState<SaveStatus>('idle')
	const timers = useRef(new Map<number, ReturnType<typeof setTimeout>>())
	const pendingValues = useRef(new Map<number, string>())
	const chains = useRef(new Map<number, Promise<void>>())
	const inFlight = useRef(0)
	// Questions whose latest save was refused for good; cleared once one goes through.
	const unsaved = useRef(new Set<number>())
	// Set when the screen closes: what is pending is sent once, but not retried forever.
	const disposed = useRef(false)
	const onClosedRef = useRef(onClosed)

	useEffect(() => {
		onClosedRef.current = onClosed
	}, [onClosed])

	const send = useCallback(
		(questionId: number, value: string): Promise<void> => {
			const run = (attempt: number): Promise<void> => {
				const previous = chains.current.get(questionId) ?? Promise.resolve()
				const next = previous.then(async () => {
					inFlight.current++
					setStatus('saving')
					try {
						await saveAnswer(attemptId, questionId, value.trim() === '' ? null : value)
						unsaved.current.delete(questionId)
						setStatus(inFlight.current > 1 ? 'saving' : 'saved')
					} catch (error) {
						const code = readDomainError(error)?.code
						if (code !== undefined && CLOSED_CODES.has(code)) {
							onClosedRef.current()
							setStatus('error')
						} else if (isTemporary(error) && !disposed.current) {
							// Kept as pending, so a newer answer replaces it and flush() sends it at once.
							setStatus('retrying')
							pendingValues.current.set(questionId, value)
							timers.current.set(
								questionId,
								setTimeout(
									() => {
										timers.current.delete(questionId)
										pendingValues.current.delete(questionId)
										void run(attempt + 1)
									},
									RETRY_DELAYS_MS[Math.min(attempt, RETRY_DELAYS_MS.length - 1)],
								),
							)
						} else {
							unsaved.current.add(questionId)
							setStatus('error')
						}
					} finally {
						inFlight.current--
					}
				})
				chains.current.set(questionId, next)
				return next
			}
			return run(0)
		},
		[attemptId],
	)

	const setAnswer = useCallback(
		(questionId: number, value: string) => {
			setAnswers((current) => new Map(current).set(questionId, value))
			pendingValues.current.set(questionId, value)
			clearTimeout(timers.current.get(questionId))
			timers.current.set(
				questionId,
				setTimeout(() => {
					timers.current.delete(questionId)
					pendingValues.current.delete(questionId)
					void send(questionId, value)
				}, AUTOSAVE_DELAY_MS),
			)
		},
		[send],
	)

	/**
	 * Saves what is still waiting for its pause and waits for every save to finish.
	 * Resolves to whether every answer is now stored: false while one is being retried
	 * or was refused.
	 */
	const flush = useCallback(async (): Promise<boolean> => {
		for (const [questionId, value] of pendingValues.current) {
			clearTimeout(timers.current.get(questionId))
			void send(questionId, value)
		}
		timers.current.clear()
		pendingValues.current.clear()
		await Promise.all(chains.current.values())
		return pendingValues.current.size === 0 && unsaved.current.size === 0
	}, [send])

	// Leaving the screen still saves what was typed in the last second.
	useEffect(() => {
		disposed.current = false
		return () => {
			void flush()
			disposed.current = true
		}
	}, [flush])

	return { answers, setAnswer, status, flush }
}
