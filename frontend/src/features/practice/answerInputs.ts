import { FIXED_CHOICES } from '@/shared/ielts/questionTypes'
import { type AttemptGroup, type AttemptQuestion } from '@/types/api/practice'

/**
 * SPEC US-30 AC2: how each question is answered.
 * - choice: radio buttons (TFNG / YNNG, one-answer multiple choice)
 * - multi: checkboxes for the whole group ("choose TWO letters"), one letter per question
 * - select: a dropdown of the group's options (matching, summary from a list)
 * - text: typed words (completion, short answer), with the word limit shown
 */
export type AnswerInput =
  | { kind: 'choice'; choices: { value: string; label: string }[] }
  | { kind: 'multi'; choices: { value: string; label: string }[] }
  | { kind: 'select'; choices: { value: string; label: string }[] }
  | { kind: 'text' }

function fromOptions(options: { label: string; text: string }[] | null) {
  return (options ?? []).map((option) => ({
    value: option.label,
    label: option.text === '' ? option.label : `${option.label}. ${option.text}`,
  }))
}

export function answerInputFor(group: AttemptGroup, question: AttemptQuestion): AnswerInput {
  const fixed = FIXED_CHOICES[group.questionType]
  if (fixed !== undefined) {
    return { kind: 'choice', choices: fixed.map((choice) => ({ value: choice, label: choice })) }
  }

  switch (group.questionType) {
    case 'multiple_choice': {
      const choices = fromOptions(question.options ?? group.options)
      return choices.length > 0 ? { kind: 'choice', choices } : { kind: 'text' }
    }
    case 'multiple_choice_multi': {
      const choices = fromOptions(group.options)
      return choices.length > 0 ? { kind: 'multi', choices } : { kind: 'text' }
    }
    case 'matching_headings':
    case 'matching_information':
    case 'matching_features':
    case 'matching_sentence_endings':
    case 'summary_completion_from_list': {
      const choices = fromOptions(question.options ?? group.options)
      return choices.length > 0 ? { kind: 'select', choices } : { kind: 'text' }
    }
    default:
      return { kind: 'text' }
  }
}

/**
 * "Choose TWO letters" is stored as one letter per question of the group: the ticked
 * letters, in alphabetical order, fill the questions in number order.
 */
export function spreadLetters(
  questionIds: readonly number[],
  letters: readonly string[],
): Map<number, string | null> {
  const sorted = [...letters].sort((a, b) => a.localeCompare(b))
  return new Map(questionIds.map((id, index) => [id, sorted[index] ?? null]))
}

/** The letters already given across the group's questions. */
export function gatheredLetters(
  questionIds: readonly number[],
  answers: ReadonlyMap<number, string>,
): string[] {
  return questionIds.flatMap((id) => {
    const answer = answers.get(id)
    return answer === undefined || answer === '' ? [] : [answer]
  })
}
