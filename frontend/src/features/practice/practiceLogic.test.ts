import { describe, expect, it } from 'vitest'
import { answerInputFor, gatheredLetters, spreadLetters } from '@/features/practice/answerInputs'
import { formatClock, reminderCrossed, secondsLeft } from '@/features/practice/countdown'
import { type AttemptGroup, type AttemptQuestion } from '@/types/api/practice'

function group(overrides: Partial<AttemptGroup> = {}): AttemptGroup {
  return {
    id: 1,
    questionType: 'true_false_not_given',
    instruction: '',
    options: null,
    wordLimit: null,
    questions: [],
    ...overrides,
  }
}

const question: AttemptQuestion = { id: 1, number: 1, prompt: 'Statement', options: null }
const options = [
  { label: 'A', text: 'first' },
  { label: 'B', text: 'second' },
]

describe('answerInputFor', () => {
  it('uses radios for TRUE / FALSE / NOT GIVEN and YES / NO / NOT GIVEN', () => {
    expect(answerInputFor(group(), question)).toEqual({
      kind: 'choice',
      choices: [
        { value: 'TRUE', label: 'TRUE' },
        { value: 'FALSE', label: 'FALSE' },
        { value: 'NOT GIVEN', label: 'NOT GIVEN' },
      ],
    })
    expect(answerInputFor(group({ questionType: 'yes_no_not_given' }), question).kind).toBe(
      'choice',
    )
  })

  it('uses radios with the question’s own options for one-answer multiple choice', () => {
    expect(
      answerInputFor(group({ questionType: 'multiple_choice' }), { ...question, options }),
    ).toEqual({
      kind: 'choice',
      choices: [
        { value: 'A', label: 'A. first' },
        { value: 'B', label: 'B. second' },
      ],
    })
  })

  it('uses checkboxes for "choose TWO" and a dropdown for matching', () => {
    expect(
      answerInputFor(group({ questionType: 'multiple_choice_multi', options }), question).kind,
    ).toBe('multi')
    expect(
      answerInputFor(group({ questionType: 'matching_headings', options }), question).kind,
    ).toBe('select')
    expect(
      answerInputFor(group({ questionType: 'summary_completion_from_list', options }), question)
        .kind,
    ).toBe('select')
  })

  it('falls back to typing when the options are missing', () => {
    expect(answerInputFor(group({ questionType: 'matching_information' }), question)).toEqual({
      kind: 'text',
    })
  })

  it('uses a text field for completion and short answers', () => {
    expect(answerInputFor(group({ questionType: 'sentence_completion' }), question)).toEqual({
      kind: 'text',
    })
    expect(answerInputFor(group({ questionType: 'short_answer' }), question)).toEqual({
      kind: 'text',
    })
  })
})

describe('choose TWO letters', () => {
  it('fills the questions in number order with the letters in alphabetical order', () => {
    expect([...spreadLetters([37, 38], ['D', 'B'])]).toEqual([
      [37, 'B'],
      [38, 'D'],
    ])
    expect([...spreadLetters([37, 38], ['C'])]).toEqual([
      [37, 'C'],
      [38, null],
    ])
  })

  it('reads back the letters already given', () => {
    expect(gatheredLetters([37, 38], new Map([[37, 'B']]))).toEqual(['B'])
  })
})

describe('countdown', () => {
  const deadline = '2026-10-22T10:00:00Z'

  it('counts whole seconds left, never below zero', () => {
    expect(secondsLeft(deadline, Date.parse('2026-10-22T09:00:00Z'))).toBe(3600)
    expect(secondsLeft(deadline, Date.parse('2026-10-22T09:59:59.500Z'))).toBe(1)
    expect(secondsLeft(deadline, Date.parse('2026-10-22T10:00:05Z'))).toBe(0)
  })

  it('formats the clock', () => {
    expect(formatClock(3600)).toBe('1:00:00')
    expect(formatClock(3547)).toBe('59:07')
    expect(formatClock(65)).toBe('1:05')
    expect(formatClock(0)).toBe('0:00')
  })

  it('reminds once when 10 minutes and 1 minute are left, the most urgent first', () => {
    expect(reminderCrossed(601, 600)).toBe(600)
    expect(reminderCrossed(600, 599)).toBeNull()
    expect(reminderCrossed(61, 59)).toBe(60)
    expect(reminderCrossed(900, 30)).toBe(60)
  })
})
