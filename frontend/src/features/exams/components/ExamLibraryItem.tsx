import { useState } from 'react'
import { useNavigate } from 'react-router'
import { PassagePicker } from '@/features/exams/components/PassagePicker'
import { useStartAttempt } from '@/features/practice/api/queries'
import { type StartAttemptInput } from '@/features/practice/api/practiceApi'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Badge } from '@/shared/ui/Badge'
import { Button } from '@/shared/ui/Button'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { type ExamSummary } from '@/types/api/exams'

/** One exam of S-20: review a draft, or practise / sit a published one (SPEC US-20 AC2). */
export function ExamLibraryItem({ exam }: { exam: ExamSummary }) {
  const navigate = useNavigate()
  const start = useStartAttempt()
  const [picking, setPicking] = useState(false)
  const titleId = `exam-${String(exam.id)}-title`
  const publishedId = exam.publishedVersionId

  function begin(input: StartAttemptInput) {
    // Starting again continues the attempt already in progress (SPEC US-20 AC3).
    start.mutate(input, {
      onSuccess: (attempt) => {
        void navigate(`/attempts/${String(attempt.id)}`)
      },
    })
  }

  return (
    <article aria-labelledby={titleId} className="flex flex-col gap-4 p-5 sm:p-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="space-y-1">
          <h2 id={titleId} className="text-base font-semibold text-slate-900">
            {exam.title}
          </h2>
          <p className="text-sm text-slate-600">
            {exam.module === 'academic' ? 'Academic' : 'General Training'} · Reading
          </p>
        </div>
        <div className="flex gap-2">
          {publishedId !== null && <Badge tone="success">Đã publish</Badge>}
          {exam.draftVersionId !== null && <Badge>Bản nháp</Badge>}
        </div>
      </div>

      <div className="flex flex-wrap gap-2">
        {exam.draftVersionId !== null && (
          <ButtonLink
            variant="secondary"
            to={`/exam-versions/${String(exam.draftVersionId)}/review`}
          >
            Review
          </ButtonLink>
        )}
        {publishedId !== null && (
          <>
            <Button
              variant="secondary"
              aria-expanded={picking}
              onClick={() => {
                setPicking((open) => !open)
              }}
            >
              Luyện tập
            </Button>
            <Button
              isLoading={start.isPending && start.variables.mode === 'test'}
              disabled={start.isPending}
              onClick={() => {
                begin({ examVersionId: publishedId, mode: 'test', sectionId: null })
              }}
            >
              Thi thử 60 phút
            </Button>
          </>
        )}
      </div>

      {picking && publishedId !== null && (
        <PassagePicker
          versionId={publishedId}
          isStarting={start.isPending}
          onPick={(sectionId) => {
            begin({ examVersionId: publishedId, mode: 'practice', sectionId })
          }}
        />
      )}

      {start.isError && <Alert variant="error">{describeError(start.error)}</Alert>}
    </article>
  )
}
