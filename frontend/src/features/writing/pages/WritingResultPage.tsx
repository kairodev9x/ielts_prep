import { useParams } from 'react-router'
import { useWritingSubmission } from '@/features/writing/api/queries'
import { WritingResultView } from '@/features/writing/components/WritingResultView'
import { ApiError, describeError } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

function WritingResult({ submissionId }: { submissionId: number }) {
  const submission = useWritingSubmission(submissionId)

  if (submission.isPending) {
    return <Spinner size="lg" label="Đang tải bài viết…" className="mx-auto text-brand-600" />
  }
  if (submission.isError) {
    const missing =
      submission.error instanceof ApiError && [403, 404].includes(submission.error.status)
    return missing ? (
      <ErrorState
        title="Không tìm thấy bài viết"
        message="Bài viết này không tồn tại hoặc không phải của bạn."
      />
    ) : (
      <ErrorState
        message={describeError(submission.error)}
        onRetry={() => {
          void submission.refetch()
        }}
      />
    )
  }

  return <WritingResultView submission={submission.data} />
}

/** S-41 Kết quả chấm. */
export function WritingResultPage() {
  const submissionId = Number(useParams()['submissionId'])

  return (
    <div className="flex flex-col gap-6">
      <title>Kết quả Writing · IELTS Prep</title>
      <header className="flex flex-wrap items-end justify-between gap-4">
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
          Kết quả chấm Writing
        </h1>
        <ButtonLink variant="secondary" to="/writing/new">
          Viết bài mới
        </ButtonLink>
      </header>
      {Number.isInteger(submissionId) && submissionId > 0 ? (
        <WritingResult key={submissionId} submissionId={submissionId} />
      ) : (
        <ErrorState title="Không tìm thấy bài viết" message="Đường dẫn không hợp lệ." />
      )}
    </div>
  )
}
