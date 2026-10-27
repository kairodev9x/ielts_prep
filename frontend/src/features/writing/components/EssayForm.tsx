import { type SubmitEvent, useId, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useSubmitEssay } from '@/features/writing/api/queries'
import { EssayTimer } from '@/features/writing/components/EssayTimer'
import { countWords, MIN_WORDS } from '@/features/writing/essay'
import { describeError, ValidationError } from '@/shared/api/errors'
import { useLocalDraft } from '@/shared/hooks/useLocalDraft'
import { isRecord } from '@/shared/lib/guards'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextAreaField } from '@/shared/ui/TextAreaField'

interface EssayDraft {
  prompt: string
  essay: string
}

export const ESSAY_DRAFT_KEY = 'writing:task2-draft'

function isEssayDraft(value: unknown): value is EssayDraft {
  return (
    isRecord(value) && typeof value['prompt'] === 'string' && typeof value['essay'] === 'string'
  )
}

/** S-40: the question, the essay with a live word count, and "Nộp bài". */
export function EssayForm() {
  const navigate = useNavigate()
  const submit = useSubmitEssay()
  const { draft, setDraft, clear } = useLocalDraft<EssayDraft>(
    ESSAY_DRAFT_KEY,
    { prompt: '', essay: '' },
    isEssayDraft,
  )
  const [errors, setErrors] = useState<{ prompt?: string; essay?: string }>({})
  const [formError, setFormError] = useState<string | null>(null)
  const promptRef = useRef<HTMLTextAreaElement>(null)
  const essayRef = useRef<HTMLTextAreaElement>(null)
  const countId = useId()

  const words = countWords(draft.essay)
  const short = words > 0 && words < MIN_WORDS

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setFormError(null)

    const found = {
      prompt: draft.prompt.trim() === '' ? 'Nhập đề bài Task 2.' : undefined,
      essay: draft.essay.trim() === '' ? 'Bài viết đang trống.' : undefined,
    }
    setErrors(found)
    if (found.prompt !== undefined) {
      promptRef.current?.focus()
      return
    }
    if (found.essay !== undefined) {
      essayRef.current?.focus()
      return
    }

    submit.mutate(
      { prompt: draft.prompt, essay: draft.essay },
      {
        onSuccess: (submission) => {
          clear()
          void navigate(`/writing/${String(submission.id)}`)
        },
        onError: (error) => {
          if (error instanceof ValidationError) {
            setErrors({ prompt: error.firstError('prompt'), essay: error.firstError('essay') })
          }
          setFormError(
            error instanceof ValidationError
              ? 'Đề bài hoặc bài viết chưa hợp lệ.'
              : describeError(error),
          )
        },
      },
    )
  }

  return (
    <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
      {formError !== null && <Alert variant="error">{formError}</Alert>}

      <TextAreaField
        ref={promptRef}
        label="Đề bài"
        required
        rows={3}
        lang="en"
        hint="Dán đề Writing Task 2 bạn đang luyện."
        value={draft.prompt}
        error={errors.prompt}
        onChange={(event) => {
          setDraft({ ...draft, prompt: event.target.value })
          setErrors({ ...errors, prompt: undefined })
        }}
      />

      <div className="flex flex-col gap-2">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <EssayTimer />
          <p id={countId} aria-live="polite" className="text-sm text-slate-600 tabular-nums">
            {words} từ
          </p>
        </div>
        <TextAreaField
          ref={essayRef}
          label="Bài viết"
          required
          rows={18}
          lang="en"
          spellCheck={false}
          textAreaClassName="font-serif text-[0.95rem]"
          value={draft.essay}
          error={errors.essay}
          onChange={(event) => {
            setDraft({ ...draft, essay: event.target.value })
            setErrors({ ...errors, essay: undefined })
          }}
        />
        {short && (
          <Alert variant="warning">
            Bài viết mới có {words} từ. IELTS yêu cầu ít nhất {MIN_WORDS} từ; bài ngắn hơn bị trừ
            điểm Task Response. Bạn vẫn có thể nộp.
          </Alert>
        )}
      </div>

      <div className="flex items-center justify-end gap-3">
        <p className="text-xs text-slate-500">Bản nháp được lưu trên trình duyệt này.</p>
        <Button type="submit" size="lg" isLoading={submit.isPending}>
          Nộp bài để chấm
        </Button>
      </div>
    </form>
  )
}
