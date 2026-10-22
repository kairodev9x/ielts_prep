import { gatheredLetters, spreadLetters } from '@/features/practice/answerInputs'
import { type AttemptGroup } from '@/types/api/practice'

interface MultiChoiceGroupProps {
  group: AttemptGroup
  choices: { value: string; label: string }[]
  answers: ReadonlyMap<number, string>
  onChange: (questionId: number, value: string) => void
}

/**
 * "Choose TWO letters A–E" (SPEC US-30 AC2: checkboxes): as many ticks as the group has
 * questions; the ticked letters are stored one per question.
 */
export function MultiChoiceGroup({ group, choices, answers, onChange }: MultiChoiceGroupProps) {
  const questionIds = group.questions.map((question) => question.id)
  const numbers = group.questions.map((question) => question.number)
  const selected = gatheredLetters(questionIds, answers)
  const limit = questionIds.length

  function toggle(letter: string, checked: boolean) {
    const next = checked ? [...selected, letter] : selected.filter((item) => item !== letter)
    for (const [questionId, value] of spreadLetters(questionIds, next)) {
      if ((answers.get(questionId) ?? '') !== (value ?? '')) onChange(questionId, value ?? '')
    }
  }

  return (
    <fieldset className="flex flex-col gap-1.5">
      <legend className="mb-1 text-sm font-medium text-slate-800">
        Câu {numbers.join(' và ')}: chọn {limit} đáp án
      </legend>
      {choices.map((choice) => {
        const checked = selected.includes(choice.value)
        return (
          <label
            key={choice.value}
            className="flex cursor-pointer items-start gap-2 text-sm text-slate-800"
          >
            <input
              type="checkbox"
              checked={checked}
              disabled={!checked && selected.length >= limit}
              onChange={(event) => {
                toggle(choice.value, event.target.checked)
              }}
              className="mt-0.5 accent-brand-600"
            />
            {choice.label}
          </label>
        )
      })}
    </fieldset>
  )
}
