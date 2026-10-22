import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { learnerFixture, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type AttemptResult } from '@/types/api/practice'

const loggedIn = { body: { data: learnerFixture } }

function resultFixture(overrides: Partial<AttemptResult> = {}): AttemptResult {
  return {
    id: 7,
    examVersionId: 12,
    examTitle: 'Cambridge 18 – Test 1',
    module: 'academic',
    mode: 'test',
    rawScore: 30,
    questionCount: 40,
    band: 7,
    submittedAt: '2026-10-22T10:00:00+00:00',
    questions: [
      {
        questionId: 1,
        number: 1,
        sectionId: 1,
        questionType: 'true_false_not_given',
        prompt: 'Bees prefer the countryside.',
        answer: 'FALSE',
        isCorrect: true,
        acceptedAnswers: ['FALSE'],
      },
      {
        questionId: 2,
        number: 2,
        sectionId: 1,
        questionType: 'summary_completion',
        prompt: 'About ____ hives.',
        answer: 'eleven',
        isCorrect: false,
        acceptedAnswers: ['ten', '10'],
      },
      {
        questionId: 3,
        number: 3,
        sectionId: 1,
        questionType: 'summary_completion',
        prompt: 'On ____.',
        answer: null,
        isCorrect: false,
        acceptedAnswers: ['roofs'],
      },
    ],
    byQuestionType: [
      { questionType: 'true_false_not_given', correct: 1, total: 1 },
      { questionType: 'summary_completion', correct: 0, total: 2 },
    ],
    ...overrides,
  }
}

function setup(result: AttemptResult | { status: number; body: unknown }) {
  mockFetch({
    'GET /api/me': loggedIn,
    'GET /api/attempts/7/result': 'status' in result ? result : { body: { data: result } },
  })
  return renderApp('/attempts/7/result')
}

// SPEC US-32 (S-31).
describe('attempt result', () => {
  it('shows the raw score and the band of a test (AC1)', async () => {
    setup(resultFixture())

    expect(await screen.findByText('30/40')).toBeInTheDocument()
    expect(screen.getByText('7.0')).toBeInTheDocument()
  })

  it('has no band in practice mode (AC1)', async () => {
    setup(resultFixture({ mode: 'practice', band: null, rawScore: 9, questionCount: 13 }))

    expect(await screen.findByText('9/13')).toBeInTheDocument()
    expect(screen.getByText('Chỉ tính ở chế độ Thi thử')).toBeInTheDocument()
  })

  it('lists every question with the answer given and the accepted ones (AC2)', async () => {
    setup(resultFixture())

    const second = (await screen.findByText('Câu 2')).closest('li')
    if (second === null) throw new Error('Question 2 is not listed')
    expect(within(second).getByText('eleven')).toBeInTheDocument()
    expect(within(second).getByText('ten / 10')).toBeInTheDocument()
    expect(within(second).getByText('Sai')).toBeInTheDocument()

    const third = screen.getByText('Câu 3').closest('li')
    if (third === null) throw new Error('Question 3 is not listed')
    expect(within(third).getByText('Bỏ trống')).toBeInTheDocument()

    const first = screen.getByText('Câu 1').closest('li')
    if (first === null) throw new Error('Question 1 is not listed')
    expect(within(first).getByText('Đúng')).toBeInTheDocument()
  })

  it('sums up right answers per question type (AC3)', async () => {
    setup(resultFixture())

    const table = await screen.findByRole('table', { name: 'Theo dạng câu' })
    expect(
      within(table).getByRole('row', { name: /TRUE \/ FALSE \/ NOT GIVEN 1\/1/ }),
    ).toBeInTheDocument()
    expect(
      within(table).getByRole('row', { name: /Summary \/ note \/ table completion 0\/2/ }),
    ).toBeInTheDocument()
  })

  it('explains that an attempt still in progress has no result yet', async () => {
    setup({
      status: 409,
      body: { error: { code: 'attempt_not_scored', message: 'x', details: {} } },
    })

    expect(
      await screen.findByText('Bài làm chưa được nộp nên chưa có kết quả.'),
    ).toBeInTheDocument()
  })
})
