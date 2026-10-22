import { formatClock } from '@/features/practice/countdown'
import { cx } from '@/shared/lib/cx'

/**
 * The time left (SPEC US-31 AC1). Screen readers get the reminders separately rather
 * than a ticking announcement every second.
 */
export function CountdownClock({ seconds }: { seconds: number }) {
  const urgent = seconds <= 60
  const low = seconds <= 600

  return (
    <p
      className={cx(
        'rounded-lg px-3 py-1.5 font-mono text-lg font-semibold tabular-nums',
        urgent
          ? 'bg-danger-50 text-danger-700'
          : low
            ? 'bg-warning-50 text-warning-800'
            : 'bg-slate-100 text-slate-800',
      )}
    >
      <span className="sr-only">Thời gian còn lại: </span>
      <time dateTime={`PT${String(seconds)}S`}>{formatClock(seconds)}</time>
    </p>
  )
}
