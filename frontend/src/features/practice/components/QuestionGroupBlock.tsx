import { answerInputFor } from '@/features/practice/answerInputs'
import { AnswerField } from '@/features/practice/components/AnswerField'
import { MultiChoiceGroup } from '@/features/practice/components/MultiChoiceGroup'
import { wordLimitText } from '@/shared/ielts/wordLimit'
import { type AttemptGroup } from '@/types/api/practice'

interface QuestionGroupBlockProps {
  group: AttemptGroup
  answers: ReadonlyMap<number, string>
  onChange: (questionId: number, value: string) => void
}

/** One group as printed in the exam: instruction, shared options, then the questions. */
export function QuestionGroupBlock({ group, answers, onChange }: QuestionGroupBlockProps) {
  const first = group.questions[0]
  const firstInput = first === undefined ? null : answerInputFor(group, first)
  const numbers = group.questions.map((question) => question.number)
  const range =
    numbers.length === 0
      ? ''
      : `Câu ${String(Math.min(...numbers))}–${String(Math.max(...numbers))}`
  const limitText = group.wordLimit === null ? null : wordLimitText(group.wordLimit)

  return (
    <section aria-label={range} className="flex flex-col gap-4">
      <header className="flex flex-col gap-1">
        <h3 className="text-sm font-semibold text-slate-900">{range}</h3>
        <p className="text-sm whitespace-pre-line text-slate-700">{group.instruction}</p>
      </header>

      {firstInput?.kind === 'select' && group.options !== null && (
        <ul className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
          {group.options.map((option) => (
            <li key={option.label}>
              <span className="font-semibold">{option.label}</span> {option.text}
            </li>
          ))}
        </ul>
      )}

      {firstInput?.kind === 'multi' ? (
        <div
          data-questions={group.questions.map((question) => question.id).join(' ')}
          tabIndex={-1}
          className="rounded-lg focus:outline-2"
        >
          <MultiChoiceGroup
            group={group}
            choices={firstInput.choices}
            answers={answers}
            onChange={onChange}
          />
        </div>
      ) : (
        <ol className="flex flex-col gap-4">
          {group.questions.map((question) => {
            const input = answerInputFor(group, question)
            if (input.kind === 'multi') return null
            return (
              <li
                key={question.id}
                data-questions={question.id}
                tabIndex={-1}
                className="flex flex-col gap-2 rounded-lg focus:outline-2"
              >
                <p className="text-sm text-slate-800">
                  <span className="mr-2 font-semibold">{question.number}</span>
                  {question.prompt}
                </p>
                <AnswerField
                  question={question}
                  input={input}
                  value={answers.get(question.id) ?? ''}
                  onChange={(value) => {
                    onChange(question.id, value)
                  }}
                  wordLimitText={limitText}
                />
              </li>
            )
          })}
        </ol>
      )}
    </section>
  )
}
