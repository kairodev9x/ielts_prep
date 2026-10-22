import { type SubmitEvent, useState } from 'react'
import { useRevisePassage } from '@/features/exams/api/queries'
import { SaveBar } from '@/features/exams/components/SaveBar'
import { nullIfBlank } from '@/features/exams/editorValues'
import { saveErrorMessage } from '@/features/exams/saveErrors'
import { TextAreaField } from '@/shared/ui/TextAreaField'
import { TextField } from '@/shared/ui/TextField'
import { type Section } from '@/types/api/exams'

interface PassageEditorProps {
  versionId: number
  section: Section
  readOnly: boolean
}

/** The passage of one section: its title and text (SPEC US-12 AC1–AC2). */
export function PassageEditor({ versionId, section, readOnly }: PassageEditorProps) {
  const revise = useRevisePassage(versionId, section.id)
  const [title, setTitle] = useState(section.title ?? '')
  const [passage, setPassage] = useState(section.passage ?? '')

  const isDirty = nullIfBlank(title) !== section.title || nullIfBlank(passage) !== section.passage

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    revise.mutate({ title: nullIfBlank(title), passage: nullIfBlank(passage) })
  }

  return (
    <form noValidate onSubmit={handleSubmit} aria-label="Passage" className="flex flex-col gap-4">
      <fieldset disabled={readOnly} className="flex flex-col gap-4">
        <TextField
          label="Tiêu đề passage"
          value={title}
          onChange={(event) => {
            setTitle(event.target.value)
          }}
        />
        <TextAreaField
          label="Nội dung passage"
          rows={24}
          textAreaClassName="font-serif text-[0.95rem]"
          value={passage}
          onChange={(event) => {
            setPassage(event.target.value)
          }}
        />
      </fieldset>
      {!readOnly && (
        <SaveBar
          isDirty={isDirty}
          isSaving={revise.isPending}
          justSaved={revise.isSuccess}
          error={revise.isError ? saveErrorMessage(revise.error, 'passage') : null}
        />
      )}
    </form>
  )
}
