import { formatDateTime } from '@/shared/lib/format'
import { type AttemptResult } from '@/types/api/practice'

/** SPEC US-32 AC1: raw score out of the questions taken, and the band in Test mode. */
export function ResultSummary({ result }: { result: AttemptResult }) {
  return (
    <dl className="grid gap-4 sm:grid-cols-3">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <dt className="text-sm text-slate-600">Điểm thô</dt>
        <dd className="mt-1 text-3xl font-semibold text-slate-900 tabular-nums">
          {result.rawScore}/{result.questionCount}
        </dd>
      </div>
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <dt className="text-sm text-slate-600">Band</dt>
        <dd className="mt-1 text-3xl font-semibold text-slate-900 tabular-nums">
          {result.band === null ? (
            <span className="text-base font-normal text-slate-500">Chỉ tính ở chế độ Thi thử</span>
          ) : (
            result.band.toFixed(1)
          )}
        </dd>
      </div>
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <dt className="text-sm text-slate-600">Nộp lúc</dt>
        <dd className="mt-1 text-base font-medium text-slate-900">
          <time dateTime={result.submittedAt}>{formatDateTime(result.submittedAt)}</time>
        </dd>
      </div>
    </dl>
  )
}
