import { useCallback, useEffect, useRef, useState } from 'react'
import { saveAnswer } from '@/features/practice/api/practiceApi'
import { readDomainError } from '@/shared/api/errors'
import { type SavedAnswer } from '@/types/api/practice'

/** SPEC US-30 AC3: an answer is saved this long after the learner stops changing it. */
export const AUTOSAVE_DELAY_MS = 1000

export type SaveStatus = 'idle' | 'saving' | 'saved' | 'error'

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
  const onClosedRef = useRef(onClosed)

  useEffect(() => {
    onClosedRef.current = onClosed
  }, [onClosed])

  const send = useCallback(
    (questionId: number, value: string): Promise<void> => {
      const previous = chains.current.get(questionId) ?? Promise.resolve()
      const next = previous.then(async () => {
        inFlight.current++
        setStatus('saving')
        try {
          await saveAnswer(attemptId, questionId, value.trim() === '' ? null : value)
          setStatus(inFlight.current > 1 ? 'saving' : 'saved')
        } catch (error) {
          const code = readDomainError(error)?.code
          if (code !== undefined && CLOSED_CODES.has(code)) {
            onClosedRef.current()
          }
          setStatus('error')
        } finally {
          inFlight.current--
        }
      })
      chains.current.set(questionId, next)
      return next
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

  /** Saves what is still waiting for its pause, and waits for every save to finish. */
  const flush = useCallback(async () => {
    for (const [questionId, value] of pendingValues.current) {
      clearTimeout(timers.current.get(questionId))
      void send(questionId, value)
    }
    timers.current.clear()
    pendingValues.current.clear()
    await Promise.all(chains.current.values())
  }, [send])

  // Leaving the screen still saves what was typed in the last second.
  useEffect(
    () => () => {
      void flush()
    },
    [flush],
  )

  return { answers, setAnswer, status, flush }
}
