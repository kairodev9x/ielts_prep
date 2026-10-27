import { useRetryGrading } from '@/features/writing/api/queries'
import { GRADING_FAILURE_MESSAGES } from '@/features/writing/essay'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { Spinner } from '@/shared/ui/Spinner'
import { type WritingSubmission } from '@/types/api/writing'

/** SPEC US-40 AC4: "Đang chấm" while it runs; on failure, why and "Chấm lại". */
export function GradingStatus({ submission }: { submission: WritingSubmission }) {
  const retry = useRetryGrading(submission.id)

  if (submission.status === 'failed') {
    return (
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Alert variant="error" className="flex-1">
          {retry.isError
            ? describeError(retry.error)
            : submission.failureCode === null
              ? 'Chấm bài không thành công.'
              : GRADING_FAILURE_MESSAGES[submission.failureCode]}
        </Alert>
        <Button
          variant="secondary"
          isLoading={retry.isPending}
          onClick={() => {
            retry.mutate()
          }}
        >
          Chấm lại
        </Button>
      </div>
    )
  }

  return (
    <div
      role="status"
      className="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-5 py-4 text-brand-800"
    >
      <Spinner size="md" />
      <div>
        <p className="font-medium">Đang chấm bài…</p>
        <p className="text-sm">Thường mất dưới một phút. Trang tự cập nhật khi có kết quả.</p>
      </div>
    </div>
  )
}
