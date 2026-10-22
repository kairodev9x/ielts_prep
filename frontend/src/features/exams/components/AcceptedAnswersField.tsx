import { wordLimitText } from '@/features/exams/draftReview'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'
import { type WordLimit } from '@/types/api/exams'

interface AcceptedAnswersFieldProps {
  questionNumber: number
  /** A closed list (TRUE / FALSE…, option letters), or null for typed answers. */
  choices: string[] | null
  wordLimit: WordLimit | null
  answers: string[]
  onChange: (answers: string[]) => void
}

/**
 * SPEC US-12 AC2: every answer the question accepts. A closed list is ticked;
 * typed answers are listed one per field (spelling variants such as "10" / "ten").
 */
export function AcceptedAnswersField({
  questionNumber,
  choices,
  wordLimit,
  answers,
  onChange,
}: AcceptedAnswersFieldProps) {
  const legend = `Đáp án chấp nhận của câu ${String(questionNumber)}`

  if (choices !== null) {
    return (
      <fieldset className="flex flex-col gap-1.5">
        <legend className="mb-1 text-sm font-medium text-slate-700">{legend}</legend>
        <div className="flex flex-wrap gap-2">
          {choices.map((choice) => (
            <label
              key={choice}
              className="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800"
            >
              <input
                type="checkbox"
                checked={answers.includes(choice)}
                onChange={(event) => {
                  onChange(
                    event.target.checked
                      ? [...answers, choice]
                      : answers.filter((answer) => answer !== choice),
                  )
                }}
                className="accent-brand-600"
              />
              {choice}
            </label>
          ))}
        </div>
      </fieldset>
    )
  }

  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="mb-1 text-sm font-medium text-slate-700">{legend}</legend>
      <p className="text-sm text-slate-500">
        {wordLimitText(wordLimit)} Thêm một ô cho mỗi cách viết được chấp nhận.
      </p>
      <ul className="flex flex-col gap-2">
        {answers.map((answer, index) => (
          // Answers may repeat while typed; the position is the identity while editing.
          <li key={index} className="grid grid-cols-[1fr_auto] items-end gap-2">
            <TextField
              label={`Đáp án ${String(index + 1)}`}
              value={answer}
              onChange={(event) => {
                onChange(answers.map((item, at) => (at === index ? event.target.value : item)))
              }}
            />
            <Button
              variant="ghost"
              size="sm"
              className="mb-1"
              onClick={() => {
                onChange(answers.filter((_, at) => at !== index))
              }}
            >
              Xoá<span className="sr-only"> đáp án {index + 1}</span>
            </Button>
          </li>
        ))}
      </ul>
      <div>
        <Button
          variant="secondary"
          size="sm"
          onClick={() => {
            onChange([...answers, ''])
          }}
        >
          {answers.length === 0 ? 'Thêm đáp án' : 'Thêm cách viết khác'}
        </Button>
      </div>
    </fieldset>
  )
}
