import { type Attempt, type AttemptGroup, type AttemptSection } from '@/types/api/practice'

const headings = [
  { label: 'i', text: 'A rapid rise in rooftop hives' },
  { label: 'ii', text: 'Why towns can suit bees' },
]
const letters = [
  { label: 'A', text: 'It strengthens memories.' },
  { label: 'B', text: 'It helps with emotions.' },
  { label: 'C', text: 'It saves time.' },
]

/**
 * Passage 1 holds one group of each input kind: questions 1–2 TRUE/FALSE/NOT GIVEN,
 * 3 sentence completion (two words), 4 matching headings, 5–6 "choose TWO".
 * Question ids equal their numbers.
 */
export function practiceSectionFixture(overrides: Partial<AttemptSection> = {}): AttemptSection {
  const groups: AttemptGroup[] = [
    {
      id: 10,
      questionType: 'true_false_not_given',
      instruction: 'Do the following statements agree with the information in the passage?',
      options: null,
      wordLimit: null,
      questions: [
        { id: 1, number: 1, prompt: 'Bees prefer the countryside.', options: null },
        { id: 2, number: 2, prompt: 'City honey is sweeter.', options: null },
      ],
    },
    {
      id: 11,
      questionType: 'sentence_completion',
      instruction: 'Complete the sentence. Choose NO MORE THAN TWO WORDS.',
      options: null,
      wordLimit: { maxWords: 2, allowsNumber: false },
      questions: [{ id: 3, number: 3, prompt: 'Hives are often kept on ____.', options: null }],
    },
    {
      id: 12,
      questionType: 'matching_headings',
      instruction: 'Choose the correct heading.',
      options: headings,
      wordLimit: null,
      questions: [{ id: 4, number: 4, prompt: 'Paragraph A', options: null }],
    },
    {
      id: 13,
      questionType: 'multiple_choice_multi',
      instruction: 'Choose TWO letters, A–C.',
      options: letters,
      wordLimit: null,
      questions: [
        { id: 5, number: 5, prompt: null, options: null },
        { id: 6, number: 6, prompt: null, options: null },
      ],
    },
  ]

  return {
    id: 100,
    position: 1,
    title: 'Urban bees',
    passage: 'Bees are thriving in cities.',
    groups,
    ...overrides,
  }
}

export function attemptFixture(overrides: Partial<Attempt> = {}): Attempt {
  return {
    id: 7,
    examVersionId: 12,
    examTitle: 'Cambridge 18 – Test 1',
    module: 'academic',
    mode: 'practice',
    status: 'in_progress',
    startedAt: '2026-10-22T09:00:00+00:00',
    deadline: null,
    sections: [practiceSectionFixture()],
    answers: [],
    ...overrides,
  }
}
