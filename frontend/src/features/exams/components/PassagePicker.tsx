import { useExamVersion } from '@/features/exams/api/queries'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { Spinner } from '@/shared/ui/Spinner'

interface PassagePickerProps {
  versionId: number
  isStarting: boolean
  onPick: (sectionId: number) => void
}

/** Practice mode works on one passage (ADR-0007): the learner picks which. */
export function PassagePicker({ versionId, isStarting, onPick }: PassagePickerProps) {
  const version = useExamVersion(versionId)

  if (version.isPending) return <Spinner size="sm" label="Đang tải các passage…" />
  if (version.isError) return <Alert variant="error">{describeError(version.error)}</Alert>

  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="mb-1 text-sm font-medium text-slate-700">Chọn passage để luyện</legend>
      <div className="flex flex-wrap gap-2">
        {version.data.sections.map((section, index) => (
          <Button
            key={section.id}
            variant="secondary"
            size="sm"
            disabled={isStarting}
            onClick={() => {
              onPick(section.id)
            }}
          >
            Passage {index + 1}
            {section.title !== null && (
              <span className="font-normal text-slate-500">· {section.title}</span>
            )}
          </Button>
        ))}
      </div>
    </fieldset>
  )
}
