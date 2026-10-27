import { CriterionScoreCard } from '@/features/writing/components/CriterionScoreCard'
import { GradingStatus } from '@/features/writing/components/GradingStatus'
import { formatBand } from '@/features/writing/essay'
import { WRITING_CRITERION_LABELS } from '@/shared/ielts/writingCriteria'
import { formatDateTime } from '@/shared/lib/format'
import { Alert } from '@/shared/ui/Alert'
import { type WritingSubmission } from '@/types/api/writing'

/** S-41: status while grading; once graded, the bands and the feedback. */
export function WritingResultView({ submission }: { submission: WritingSubmission }) {
  return (
    <div className="flex flex-col gap-6">
      {submission.status !== 'graded' || submission.criteria === null ? (
        <GradingStatus submission={submission} />
      ) : (
        <>
          <section className="flex flex-wrap items-center gap-6 rounded-2xl border border-slate-200 bg-white p-5">
            <div>
              <p className="text-sm text-slate-600">Band ước lượng</p>
              <p className="text-5xl font-semibold text-slate-900">
                {formatBand(submission.overallBand ?? 0)}
              </p>
            </div>
            <dl className="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-4">
              {submission.criteria.map((score) => (
                <div key={score.criterion}>
                  <dt className="text-slate-500">{WRITING_CRITERION_LABELS[score.criterion]}</dt>
                  <dd className="font-semibold text-slate-900">{formatBand(score.band)}</dd>
                </div>
              ))}
            </dl>
          </section>
          {/* SPEC US-41 AC3. */}
          <Alert variant="info">
            Điểm do AI ước lượng theo tiêu chí chấm công khai của IELTS, không phải điểm chính thức.
          </Alert>
          <div className="grid gap-4 lg:grid-cols-2">
            {submission.criteria.map((score) => (
              <CriterionScoreCard key={score.criterion} score={score} />
            ))}
          </div>
        </>
      )}

      <details className="rounded-2xl border border-slate-200 bg-white p-5">
        <summary className="cursor-pointer font-medium text-slate-900">
          Đề bài và bài viết ({submission.wordCount} từ, nộp lúc{' '}
          {formatDateTime(submission.submittedAt)})
        </summary>
        <div className="mt-4 flex flex-col gap-4">
          <p lang="en" className="text-sm font-medium whitespace-pre-line text-slate-800">
            {submission.prompt}
          </p>
          <p lang="en" className="font-serif leading-relaxed whitespace-pre-line text-slate-800">
            {submission.essay}
          </p>
        </div>
      </details>
    </div>
  )
}
