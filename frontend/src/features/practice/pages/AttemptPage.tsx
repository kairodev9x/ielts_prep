import { Navigate, useParams } from 'react-router'
import { useAttempt } from '@/features/practice/api/queries'
import { AttemptScreen } from '@/features/practice/components/AttemptScreen'
import { ApiError, describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

function AttemptLoader({ attemptId }: { attemptId: number }) {
  const attempt = useAttempt(attemptId)

  if (attempt.isPending) {
    return (
      <div className="flex justify-center py-12 text-brand-600">
        <Spinner size="lg" label="Đang mở bài làm…" />
      </div>
    )
  }

  if (attempt.isError) {
    const missing = attempt.error instanceof ApiError && [403, 404].includes(attempt.error.status)
    return missing ? (
      <ErrorState
        title="Không tìm thấy bài làm"
        message="Bài làm này không tồn tại hoặc không phải của bạn."
      />
    ) : (
      <ErrorState
        message={describeError(attempt.error)}
        onRetry={() => {
          void attempt.refetch()
        }}
      />
    )
  }

  // Submitted already (or its time ran out while the learner was away): show the result.
  if (attempt.data.status !== 'in_progress') {
    return <Navigate to={`/attempts/${String(attemptId)}/result`} replace />
  }

  return (
    <>
      <title>{`${attempt.data.examTitle} · IELTS Prep`}</title>
      <AttemptScreen attempt={attempt.data} />
    </>
  )
}

/** S-30 Làm bài. */
export function AttemptPage() {
  const attemptId = Number(useParams()['attemptId'])

  if (!Number.isInteger(attemptId) || attemptId < 1) {
    return <ErrorState title="Không tìm thấy bài làm" message="Đường dẫn không hợp lệ." />
  }

  return <AttemptLoader key={attemptId} attemptId={attemptId} />
}
