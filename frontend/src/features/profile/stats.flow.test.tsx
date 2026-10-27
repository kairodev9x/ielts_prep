import { fireEvent, screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type QuestionType } from '@/types/api/generated'
import { type BandPoint, type MasteryOverview, type QuestionTypeMastery } from '@/types/api/stats'

const loggedIn = { body: { data: learnerFixture } }

function typeMastery(
  questionType: QuestionType,
  mastery: number | null,
  sampleSize: number,
): QuestionTypeMastery {
  const hasEnoughData = sampleSize >= 8
  return {
    questionType,
    mastery,
    sampleSize,
    hasEnoughData,
    isWeakness: hasEnoughData && (mastery ?? 1) < 0.6,
  }
}

const overview: MasteryOverview = {
  questionTypes: [
    typeMastery('true_false_not_given', 0.9, 20),
    typeMastery('matching_headings', 0.45, 20),
    typeMastery('short_answer', 0.3, 10),
    typeMastery('sentence_completion', 0.2, 5),
    typeMastery('yes_no_not_given', null, 0),
  ],
  weaknesses: [typeMastery('short_answer', 0.3, 10), typeMastery('matching_headings', 0.45, 20)],
  window: 20,
  minSampleSize: 8,
  weaknessBelow: 0.6,
}

const bands: BandPoint[] = [
  { attemptId: 1, examVersionId: 12, band: 6, rawScore: 23, scoredAt: '2026-10-20T10:00:00+00:00' },
  { attemptId: 2, examVersionId: 12, band: 7, rawScore: 30, scoredAt: '2026-10-21T10:00:00+00:00' },
]

const writingCriteria = {
  criteria: [
    { criterion: 'task_response', averageBand: 7, sampleSize: 4, isWeakness: false },
    { criterion: 'coherence_cohesion', averageBand: 7, sampleSize: 4, isWeakness: false },
    { criterion: 'lexical_resource', averageBand: 7, sampleSize: 4, isWeakness: false },
    { criterion: 'grammatical_range', averageBand: 6, sampleSize: 4, isWeakness: true },
  ],
  window: 5,
  minEssays: 3,
  gap: 0.5,
}

function setup(routes: Record<string, MockResponse> = {}) {
  mockFetch({
    'GET /api/me': loggedIn,
    'GET /api/stats/mastery': { body: { data: overview } },
    'GET /api/stats/reading-bands': { body: { data: bands } },
    'GET /api/stats/writing-criteria': { body: { data: writingCriteria } },
    'GET /api/stats/writing-bands': {
      body: { data: [{ submissionId: 4, band: 6.5, gradedAt: '2026-10-25T10:00:00+00:00' }] },
    },
    ...routes,
  })
  return renderApp('/stats')
}

// SPEC US-50 (S-50).
describe('statistics', () => {
  it('shows mastery per question type over the latest answers (AC1)', async () => {
    setup()

    const table = await screen.findByRole('table', { name: /Mức thành thạo theo dạng câu/ })
    expect(within(table).getByText(/Tỉ lệ đúng trên 20 câu gần nhất/)).toBeInTheDocument()
    expect(
      within(table).getByRole('row', { name: /TRUE \/ FALSE \/ NOT GIVEN 90% 20 câu/ }),
    ).toBeInTheDocument()
    expect(
      within(table).getByRole('row', { name: /YES \/ NO \/ NOT GIVEN Chưa làm/ }),
    ).toBeInTheDocument()
  })

  it('says a type with fewer than 8 answers has too little data, not a weakness (AC2)', async () => {
    setup()

    const row = await screen.findByRole('row', { name: /^Sentence completion/ })
    expect(row).toHaveTextContent('Chưa đủ dữ liệu (5/8 câu)')
    expect(row).not.toHaveTextContent('Điểm yếu')
  })

  it('lists the weaknesses, weakest first (AC3)', async () => {
    setup()

    const section = await screen.findByRole('region', { name: 'Điểm yếu' })
    expect(
      within(section)
        .getAllByRole('listitem')
        .map((item) => item.textContent),
    ).toEqual(['Short answer30% đúng · 10 câu', 'Matching headings45% đúng · 20 câu'])
  })

  it('charts the Reading band of each test, with details on focus and as a table (AC4)', async () => {
    setup()

    const chart = await screen.findByRole('group', { name: 'Biểu đồ band Reading' })
    const points = within(chart).getAllByRole('img')
    expect(points).toHaveLength(2)

    fireEvent.focus(points[1] as Element)
    expect(screen.getByText('Band 7.0')).toBeInTheDocument()

    const table = screen.getByRole('table', { name: 'Band Reading theo thời gian' })
    expect(within(table).getAllByRole('row')).toHaveLength(3)
  })

  it('invites a first test when there are no bands yet', async () => {
    setup({ 'GET /api/stats/reading-bands': { body: { data: [] } } })

    expect(await screen.findByText('Chưa có bài thi thử nào')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Chọn đề để thi thử' })).toHaveAttribute(
      'href',
      '/exams',
    )
  })

  it('shows the mean band per Writing criterion, weak ones marked, and the Writing band chart (AC4, AC5)', async () => {
    setup()

    const table = await screen.findByRole('table', { name: /Tiêu chí Writing/ })
    expect(
      within(table).getByRole('row', {
        name: /Grammatical Range & Accuracy\s*Điểm yếu\s*6\.0\s*4/,
      }),
    ).toBeInTheDocument()
    expect(within(table).getByRole('row', { name: /^Task Response 7\.0 4$/ })).toBeInTheDocument()
    expect(await screen.findByRole('group', { name: 'Biểu đồ band Writing' })).toBeInTheDocument()
  })
})
