import { useAttemptsInProgress } from '@/features/practice/api/queries'
import { formatDateTime } from '@/shared/lib/format'
import { ButtonLink } from '@/shared/ui/ButtonLink'

/** SPEC US-60 AC1: unfinished attempts, each with "Tiếp tục". Hidden when there is none. */
export function ContinueAttempts() {
  const attempts = useAttemptsInProgress()
  if (attempts.data === undefined || attempts.data.length === 0) return null

  return (
    <section aria-labelledby="continue-heading" className="flex flex-col gap-3">
      <h2 id="continue-heading" className="text-base font-semibold text-slate-900">
        Bài đang làm dở
      </h2>
      <ul className="flex flex-col gap-2">
        {attempts.data.map((attempt) => (
          <li
            key={attempt.id}
            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4"
          >
            <div className="min-w-0 space-y-0.5">
              <p className="font-medium text-slate-900">{attempt.examTitle}</p>
              <p className="text-sm text-slate-600">
                {attempt.mode === 'test'
                  ? `Thi thử · hết giờ lúc ${formatDateTime(attempt.deadline ?? attempt.startedAt)}`
                  : `Luyện tập Passage ${String(attempt.sectionPosition ?? 1)}`}{' '}
                · đã làm {attempt.answeredCount}/{attempt.questionCount} câu
              </p>
            </div>
            <ButtonLink to={`/attempts/${String(attempt.id)}`}>Tiếp tục</ButtonLink>
          </li>
        ))}
      </ul>
    </section>
  )
}
