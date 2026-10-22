import {
  type ExamVersion,
  type Question,
  type QuestionGroup,
  type Section,
} from '@/types/api/exams'

export function questionFixture(overrides: Partial<Question> = {}): Question {
  return {
    id: 1,
    number: 1,
    prompt: 'Glass was first made in Egypt.',
    options: null,
    acceptedAnswers: ['FALSE'],
    ...overrides,
  }
}

export function groupFixture(overrides: Partial<QuestionGroup> = {}): QuestionGroup {
  return {
    id: 1,
    position: 1,
    questionType: 'true_false_not_given',
    instruction:
      'Do the following statements agree with the information given in Reading Passage 1?',
    options: null,
    wordLimit: null,
    questions: [questionFixture()],
    ...overrides,
  }
}

export function sectionFixture(overrides: Partial<Section> = {}): Section {
  return {
    id: 1,
    position: 1,
    title: 'The history of glass',
    passage: 'Glass is older than writing.',
    groups: [groupFixture()],
    ...overrides,
  }
}

/**
 * A draft of 40 questions over three passages: 13 + 13 + 14, numbered 1–40,
 * ids equal to their numbers. Section ids 1–3, group ids 10, 20, 30.
 */
export function readingDraftFixture(overrides: Partial<ExamVersion> = {}): ExamVersion {
  const counts = [13, 13, 14]
  let number = 0
  const sections = counts.map((count, index) => {
    const questions = Array.from({ length: count }, () => {
      number++
      return questionFixture({ id: number, number, prompt: `Statement ${String(number)}.` })
    })
    return sectionFixture({
      id: index + 1,
      position: index + 1,
      title: `Passage title ${String(index + 1)}`,
      passage: `Text of passage ${String(index + 1)}.`,
      groups: [groupFixture({ id: (index + 1) * 10, questions })],
    })
  })

  return {
    id: 12,
    examId: 3,
    number: 1,
    state: 'draft',
    publishedAt: null,
    title: 'Cambridge 18 – Test 1',
    module: 'academic',
    skill: 'reading',
    sections,
    ...overrides,
  }
}
