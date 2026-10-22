import { useParams } from 'react-router'
import { useAttemptResult } from '@/features/practice/api/queries'
import { QuestionResultList } from '@/features/practice/components/QuestionResultList'
import { QuestionTypeBreakdown } from '@/features/practice/components/QuestionTypeBreakdown'
import { ResultSummary } from '@/features/practice/components/ResultSummary'
import { ApiError, describeError } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

function AttemptResultView({ attemptId }: { attemptId: number }) {
  const result = useAttemptResult(attemptId)

  if (result.isPending) {
    return (
      <div className="flex justify-center py-12 text-brand-600">
        <Spinner size="lg" label="Đang chấm bài…" />
      </div>
    )
  }

  if (result.isError) {
    const status = result.error instanceof ApiError ? result.error.status : null
    if (status === 403 || status === 404) {
      return (
        <ErrorState
          title="Không tìm thấy kết quả"
          message="Bài làm này không tồn tại hoặc không phải của bạn."
        />
      )
    }
    return (
      <ErrorState
        message={
          status === 409
            ? 'Bài làm chưa được nộp nên chưa có kết quả.'
            : describeError(result.error)
        }
        onRetry={() => {
          void result.refetch()
        }}
      />
    )
  }

  const data = result.data
  return (
    <div className="flex flex-col gap-8">
      <title>{`Kết quả · ${data.examTitle} · IELTS Prep`}</title>
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div className="space-y-1">
          <p className="text-sm text-slate-600">
            {data.mode === 'test' ? 'Kết quả thi thử' : 'Kết quả luyện tập'}
          </p>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{data.examTitle}</h1>
        </div>
        <ButtonLink variant="secondary" to="/exams">
          Về danh sách đề
        </ButtonLink>
      </header>

      <ResultSummary result={data} />

      <section className="rounded-2xl border border-slate-200 bg-white p-5">
        <QuestionTypeBreakdown results={data.byQuestionType} />
      </section>

      <section aria-labelledby="answers-heading" className="flex flex-col gap-3">
        <h2 id="answers-heading" className="text-base font-semibold text-slate-900">
          Từng câu
        </h2>
        <QuestionResultList questions={data.questions} />
      </section>
    </div>
  )
}

/** S-31 Kết quả. */
export function AttemptResultPage() {
  const attemptId = Number(useParams()['attemptId'])

  if (!Number.isInteger(attemptId) || attemptId < 1) {
    return <ErrorState title="Không tìm thấy kết quả" message="Đường dẫn không hợp lệ." />
  }

  return <AttemptResultView key={attemptId} attemptId={attemptId} />
}
