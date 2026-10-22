import { type AnswerInput } from '@/features/practice/answerInputs'
import { cx } from '@/shared/lib/cx'
import { fieldControlClassName } from '@/shared/ui/fieldStyles'
import { type AttemptQuestion } from '@/types/api/practice'

interface AnswerFieldProps {
  question: AttemptQuestion
  input: Exclude<AnswerInput, { kind: 'multi' }>
  value: string
  onChange: (value: string) => void
  /** Shown under typed answers (SPEC US-30 AC2). */
  wordLimitText: string | null
}

/** The answer control of one question: radios, a dropdown or a text field. */
export function AnswerField({ question, input, value, onChange, wordLimitText }: AnswerFieldProps) {
  const label = `Câu ${String(question.number)}`
  const name = `answer-${String(question.id)}`

  if (input.kind === 'choice') {
    return (
      <fieldset className="flex flex-col gap-1.5">
        <legend className="sr-only">{label}</legend>
        {input.choices.map((choice) => (
          <label
            key={choice.value}
            className="flex cursor-pointer items-start gap-2 text-sm text-slate-800"
          >
            <input
              type="radio"
              name={name}
              value={choice.value}
              checked={value === choice.value}
              onChange={() => {
                onChange(choice.value)
              }}
              className="mt-0.5 accent-brand-600"
            />
            {choice.label}
          </label>
        ))}
      </fieldset>
    )
  }

  if (input.kind === 'select') {
    return (
      <select
        aria-label={label}
        value={value}
        onChange={(event) => {
          onChange(event.target.value)
        }}
        className={cx('h-10 max-w-full', fieldControlClassName(false))}
      >
        <option value="">— Chọn —</option>
        {input.choices.map((choice) => (
          <option key={choice.value} value={choice.value}>
            {choice.label}
          </option>
        ))}
      </select>
    )
  }

  const hintId = `${name}-hint`
  return (
    <div className="flex flex-col gap-1">
      <input
        type="text"
        aria-label={label}
        aria-describedby={wordLimitText === null ? undefined : hintId}
        autoComplete="off"
        spellCheck={false}
        value={value}
        onChange={(event) => {
          onChange(event.target.value)
        }}
        className={cx('h-10 w-full max-w-sm', fieldControlClassName(false))}
      />
      {wordLimitText !== null && (
        <p id={hintId} className="text-xs text-slate-500">
          {wordLimitText}
        </p>
      )}
    </div>
  )
}
