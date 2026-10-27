/** Reminders at 10 and 1 minutes left, without blocking (SPEC US-31 AC2). */
export const REMINDER_SECONDS = [600, 60] as const

/** Whole seconds left before the deadline, never below zero. */
export function secondsLeft(deadline: string, now: number): number {
  return Math.max(0, Math.ceil((Date.parse(deadline) - now) / 1000))
}

/** "59:07", or "1:02:05" past an hour. */
export function formatClock(seconds: number): string {
  const hours = Math.floor(seconds / 3600)
  const minutes = Math.floor((seconds % 3600) / 60)
  const rest = seconds % 60
  const mm = String(minutes).padStart(hours > 0 ? 2 : 1, '0')
  const ss = String(rest).padStart(2, '0')
  return hours > 0 ? `${String(hours)}:${mm}:${ss}` : `${mm}:${ss}`
}

/**
 * The reminder due when the time left crosses a threshold, or null. When a sleeping tab
 * crosses both at once, the more urgent one wins.
 */
export function reminderCrossed(before: number, after: number): number | null {
  const crossed = REMINDER_SECONDS.filter((threshold) => before > threshold && after <= threshold)
  return crossed.length === 0 ? null : Math.min(...crossed)
}
