import { useNavigate } from 'react-router'
import { useCreateNewVersion, usePublishExamVersion } from '@/features/exams/api/queries'
import { publishCheck, publishProblems, type PublishCheck } from '@/features/exams/draftReview'
import { describeError, readDomainError } from '@/shared/api/errors'
import { formatDateTime } from '@/shared/lib/format'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { type ExamVersion } from '@/types/api/exams'

/** The server's list when it refuses to publish (it re-checks what the screen shows). */
function serverCheck(error: unknown): PublishCheck | null {
  const domainError = readDomainError(error)
  if (domainError?.code !== 'exam_version_not_publishable') return null
  const { questionCount, questionsWithoutAnswer } = domainError.details
  return typeof questionCount === 'number' && Array.isArray(questionsWithoutAnswer)
    ? {
        questionCount,
        questionsWithoutAnswer: questionsWithoutAnswer.filter(
          (number): number is number => typeof number === 'number',
        ),
      }
    : null
}

/**
 * SPEC US-12 AC5–AC6: publish once nothing blocks it; a published version is read-only
 * and edits go into a new version.
 */
export function PublishPanel({ version }: { version: ExamVersion }) {
  const navigate = useNavigate()
  const publish = usePublishExamVersion(version.id)
  const newVersion = useCreateNewVersion(version.id)

  if (version.state === 'published') {
    return (
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Alert variant="success" className="flex-1">
          Đã publish
          {version.publishedAt !== null && ` lúc ${formatDateTime(version.publishedAt)}`}. Phiên bản
          này không sửa được nữa; lịch sử làm bài giữ nguyên khi bạn tạo phiên bản mới.
        </Alert>
        <Button
          variant="secondary"
          isLoading={newVersion.isPending}
          onClick={() => {
            newVersion.mutate(undefined, {
              onSuccess: (draft) => {
                void navigate(`/exam-versions/${String(draft.id)}/review`)
              },
            })
          }}
        >
          Tạo phiên bản mới
        </Button>
        {newVersion.isError && <Alert variant="error">{describeError(newVersion.error)}</Alert>}
      </div>
    )
  }

  const problems = publishProblems(serverCheck(publish.error) ?? publishCheck(version))

  return (
    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      {problems.length > 0 ? (
        <Alert variant="warning" title="Chưa publish được" className="flex-1">
          <ul className="list-disc pl-5">
            {problems.map((problem) => (
              <li key={problem}>{problem}</li>
            ))}
          </ul>
        </Alert>
      ) : (
        <Alert variant="info" className="flex-1">
          Đủ 40 câu và câu nào cũng có đáp án. Publish xong đề sẽ dùng để làm bài và không sửa được
          nữa.
        </Alert>
      )}
      {publish.isError && serverCheck(publish.error) === null && (
        <Alert variant="error">{describeError(publish.error)}</Alert>
      )}
      <Button
        disabled={problems.length > 0}
        isLoading={publish.isPending}
        onClick={() => {
          publish.mutate()
        }}
      >
        Publish
      </Button>
    </div>
  )
}
