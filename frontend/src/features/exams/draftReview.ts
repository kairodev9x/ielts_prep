import {
  type ExamVersion,
  type Option,
  type Question,
  type QuestionGroup,
  type QuestionType,
  type Section,
  type WordLimit,
} from '@/types/api/exams'

/** A full Reading test; publishing needs exactly this many (backend ExamVersion). */
export const REQUIRED_QUESTION_COUNT = 40

/** SPEC US-12 AC3: a question without an answer is flagged. */
export function questionNeedsReview(question: Question): boolean {
  return question.acceptedAnswers.length === 0
}

export function groupNeedsReview(group: QuestionGroup): boolean {
  return group.questions.some(questionNeedsReview)
}

export function allQuestions(version: ExamVersion): Question[] {
  return version.sections.flatMap((section) => section.groups.flatMap((group) => group.questions))
}

export interface PublishCheck {
  questionCount: number
  questionsWithoutAnswer: number[]
}

export function publishCheck(version: ExamVersion): PublishCheck {
  const questions = allQuestions(version)
  return {
    questionCount: questions.length,
    questionsWithoutAnswer: questions
      .filter(questionNeedsReview)
      .map((question) => question.number)
      .sort((a, b) => a - b),
  }
}

/** SPEC US-12 AC5: everything that blocks publishing, in the learner's words. */
export function publishProblems(check: PublishCheck): string[] {
  const problems: string[] = []
  if (check.questionCount !== REQUIRED_QUESTION_COUNT) {
    problems.push(
      `Đề có ${String(check.questionCount)} câu, cần đúng ${String(REQUIRED_QUESTION_COUNT)} câu.`,
    )
  }
  if (check.questionsWithoutAnswer.length > 0) {
    problems.push(`Câu chưa có đáp án: ${check.questionsWithoutAnswer.join(', ')}.`)
  }
  return problems
}

const FIXED_CHOICES: Partial<Record<QuestionType, string[]>> = {
  true_false_not_given: ['TRUE', 'FALSE', 'NOT GIVEN'],
  yes_no_not_given: ['YES', 'NO', 'NOT GIVEN'],
}

/**
 * The answers a question can take when they come from a closed list (TFNG, option
 * letters), or null when the answer is typed (completion, short answer).
 */
export function answerChoices(
  type: QuestionType,
  group: QuestionGroup,
  question: Question,
): string[] | null {
  const fixed = FIXED_CHOICES[type]
  if (fixed !== undefined) return fixed

  const options: Option[] | null = question.options ?? group.options
  return options === null || options.length === 0 ? null : options.map((option) => option.label)
}

/** The group's word limit, as read from its instruction. */
export function wordLimitText(wordLimit: WordLimit | null): string {
  if (wordLimit === null) return 'Không có giới hạn từ.'
  const words = `Tối đa ${String(wordLimit.maxWords)} từ`
  return wordLimit.allowsNumber ? `${words} và/hoặc một số.` : `${words}.`
}

/** "Passage 2" — sections are listed in order. */
export function sectionLabel(index: number): string {
  return `Passage ${String(index + 1)}`
}

function mapSections(version: ExamVersion, update: (section: Section) => Section): ExamVersion {
  return { ...version, sections: version.sections.map(update) }
}

function mapGroups(
  version: ExamVersion,
  update: (group: QuestionGroup) => QuestionGroup,
): ExamVersion {
  return mapSections(version, (section) => ({ ...section, groups: section.groups.map(update) }))
}

/* The cached version after one block was saved: only that block changes. */

export function withSection(version: ExamVersion, saved: Section): ExamVersion {
  return mapSections(version, (section) => (section.id === saved.id ? saved : section))
}

export function withGroup(version: ExamVersion, saved: QuestionGroup): ExamVersion {
  return mapGroups(version, (group) => (group.id === saved.id ? saved : group))
}

export function withQuestion(version: ExamVersion, saved: Question): ExamVersion {
  return mapGroups(version, (group) =>
    group.questions.some((question) => question.id === saved.id)
      ? {
          ...group,
          questions: group.questions.map((question) =>
            question.id === saved.id ? saved : question,
          ),
        }
      : group,
  )
}
