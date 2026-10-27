import { Link } from 'react-router'
import { useWritingBands, useWritingSubmissions } from '@/features/writing/api/queries'
import { formatBand, WRITING_STATUS_LABELS } from '@/features/writing/essay'
import { describeError } from '@/shared/api/errors'
import { formatDateTime } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/Badge'
import { BandLineChart } from '@/shared/ui/BandLineChart'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { EmptyState } from '@/shared/ui/EmptyState'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

/** S-42: every essay with its date, question and band, and the band trend. */
export function WritingHistory() {
  const submissions = useWritingSubmissions()
  const bands = useWritingBands()

  if (submissions.isPending) {
    return (
      <Spinner size="lg" label="Đang tải lịch sử Writing…" className="mx-auto text-brand-600" />
    )
  }
  if (submissions.isError) {
    return (
      <ErrorState
        message={describeError(submissions.error)}
        onRetry={() => {
          void submissions.refetch()
        }}
      />
    )
  }
  if (submissions.data.length === 0) {
    return (
      <EmptyState
        title="Chưa có bài viết nào"
        description="Viết một bài Task 2 để AI chấm theo 4 tiêu chí của IELTS."
        action={<ButtonLink to="/writing/new">Viết bài mới</ButtonLink>}
      />
    )
  }

  return (
    <div className="flex flex-col gap-6">
      {bands.data !== undefined && bands.data.length > 0 && (
        <section className="rounded-2xl border border-slate-200 bg-white p-5">
          <BandLineChart
            title="Band Writing theo thời gian"
            description="Các bài đã chấm, cũ đến mới."
            label="Biểu đồ band Writing"
            points={bands.data.map((point) => ({
              id: point.submissionId,
              band: point.band,
              at: point.gradedAt,
            }))}
          />
        </section>
      )}
      <ul className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white shadow-sm">
        {submissions.data.map((submission) => (
          <li key={submission.id}>
            <Link
              to={`/writing/${String(submission.id)}`}
              className="flex flex-wrap items-center justify-between gap-3 p-5 hover:bg-slate-50"
            >
              <div className="min-w-0 flex-1 space-y-1">
                <p lang="en" className="line-clamp-2 text-sm font-medium text-slate-900">
                  {submission.prompt}
                </p>
                <p className="text-xs text-slate-500">
                  <time dateTime={submission.submittedAt}>
                    {formatDateTime(submission.submittedAt)}
                  </time>{' '}
                  · {submission.wordCount} từ
                </p>
              </div>
              {submission.overallBand !== null ? (
                <p className="text-lg font-semibold text-slate-900">
                  <span className="sr-only">Band </span>
                  {formatBand(submission.overallBand)}
                </p>
              ) : (
                <Badge tone={submission.status === 'failed' ? 'danger' : 'info'}>
                  {WRITING_STATUS_LABELS[submission.status]}
                </Badge>
              )}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  )
}
