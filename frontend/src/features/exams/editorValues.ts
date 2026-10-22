import { type Option } from '@/types/api/exams'

/*
 * What an editor sends: trimmed, without empty rows. An editor has unsaved changes
 * when its cleaned input differs from the saved block.
 */

export function nullIfBlank(value: string): string | null {
  const trimmed = value.trim()
  return trimmed === '' ? null : trimmed
}

/** Rows left fully blank are dropped; no rows at all is "no options". */
export function cleanOptions(options: readonly Option[]): Option[] | null {
  const kept = options
    .map((option) => ({ label: option.label.trim(), text: option.text.trim() }))
    .filter((option) => option.label !== '' || option.text !== '')
  return kept.length === 0 ? null : kept
}

export function cleanAnswers(answers: readonly string[]): string[] {
  return [...new Set(answers.map((answer) => answer.trim()).filter((answer) => answer !== ''))]
}

export function sameOptions(a: readonly Option[] | null, b: readonly Option[] | null): boolean {
  if (a === null || b === null) return a === b
  return (
    a.length === b.length &&
    a.every((option, index) => option.label === b[index]?.label && option.text === b[index].text)
  )
}

/** Same accepted answers, in any order. */
export function sameAnswers(a: readonly string[], b: readonly string[]): boolean {
  return a.length === b.length && a.every((answer) => b.includes(answer))
}
