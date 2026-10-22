import { useParams } from 'react-router'
import { useExamVersion } from '@/features/exams/api/queries'
import { ReviewWorkspace } from '@/features/exams/components/ReviewWorkspace'
import { ApiError, describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

function ExamReview({ versionId }: { versionId: number }) {
  const version = useExamVersion(versionId)

  if (version.isPending) {
    return (
      <div className="flex justify-center py-12 text-brand-600">
        <Spinner size="lg" label="Đang tải bản nháp…" />
      </div>
    )
  }

  if (version.isError) {
    const missing = version.error instanceof ApiError && [403, 404].includes(version.error.status)
    return missing ? (
      <ErrorState
        title="Không tìm thấy đề"
        message="Đề này không tồn tại hoặc không phải của bạn."
      />
    ) : (
      <ErrorState
        message={describeError(version.error)}
        onRetry={() => {
          void version.refetch()
        }}
      />
    )
  }

  return (
    <>
      <title>{`Review · ${version.data.title} · IELTS Prep`}</title>
      {/* A new version gets fresh editors rather than the previous version's input. */}
      <ReviewWorkspace key={version.data.id} version={version.data} />
    </>
  )
}

/** S-12 Review bản nháp. */
export function ExamReviewPage() {
  const { examVersionId } = useParams()
  const versionId = Number(examVersionId)

  if (!Number.isInteger(versionId) || versionId < 1) {
    return <ErrorState title="Không tìm thấy đề" message="Đường dẫn không hợp lệ." />
  }

  return <ExamReview versionId={versionId} />
}
