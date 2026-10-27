import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { importJobFixture } from '@/test/importFixtures'
import { learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

const loggedIn = { body: { data: learnerFixture } }
const noWeaknesses = {
  body: {
    data: { questionTypes: [], weaknesses: [], window: 20, minSampleSize: 8, weaknessBelow: 0.6 },
  },
}
const noCriteria = { body: { data: { criteria: [], window: 5, minEssays: 3, gap: 0.5 } } }
const anExam = {
  body: {
    data: [
      {
        id: 1,
        title: 'Cambridge 18 – Test 1',
        module: 'academic',
        skill: 'reading',
        publishedVersionId: 12,
        draftVersionId: null,
        attemptCount: 0,
        lastBand: null,
        inProgressAttemptId: null,
      },
    ],
  },
}

function importRequests(requests: { path: string }[]): number {
  return requests.filter((request) => request.path === '/api/imports').length
}

function pause(): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, 50))
}

function setup(routes: Record<string, MockResponse>) {
  mockFetch({
    'GET /api/me': loggedIn,
    'GET /api/exams': anExam,
    'GET /api/imports': { body: { data: [] } },
    'GET /api/attempts/in-progress': { body: { data: [] } },
    'GET /api/stats/mastery': noWeaknesses,
    'GET /api/stats/writing-criteria': noCriteria,
    ...routes,
  })
  return renderApp('/')
}

// SPEC US-60 (S-00).
describe('home', () => {
  it('offers to continue an unfinished attempt (AC1)', async () => {
    setup({
      'GET /api/attempts/in-progress': {
        body: {
          data: [
            {
              id: 7,
              examTitle: 'Cambridge 18 – Test 1',
              mode: 'practice',
              sectionPosition: 2,
              answeredCount: 5,
              questionCount: 13,
              startedAt: '2026-10-27T09:00:00+00:00',
              deadline: null,
            },
          ],
        },
      },
    })

    const section = await screen.findByRole('region', { name: 'Bài đang làm dở' })
    expect(section).toHaveTextContent('Luyện tập Passage 2 · đã làm 5/13 câu')
    expect(within(section).getByRole('link', { name: 'Tiếp tục' })).toHaveAttribute(
      'href',
      '/attempts/7',
    )
  })

  it('shows an import that is running (AC1)', async () => {
    setup({
      'GET /api/imports': {
        body: {
          data: [
            importJobFixture({
              title: 'Cambridge 19 – Test 2',
              status: 'extracting',
              examVersionId: null,
            }),
          ],
        },
      },
    })

    const section = await screen.findByRole('region', { name: 'Import gần đây' })
    expect(section).toHaveTextContent('Cambridge 19 – Test 2')
    expect(section).toHaveTextContent('Đang extract')
  })

  it('highlights at most 3 weaknesses (AC1)', async () => {
    const weak = (questionType: string, mastery: number) => ({
      questionType,
      mastery,
      sampleSize: 20,
      hasEnoughData: true,
      isWeakness: true,
    })
    setup({
      'GET /api/stats/mastery': {
        body: {
          data: {
            questionTypes: [],
            weaknesses: [
              weak('short_answer', 0.3),
              weak('matching_headings', 0.4),
              weak('matching_features', 0.5),
              weak('diagram_label_completion', 0.55),
            ],
            window: 20,
            minSampleSize: 8,
            weaknessBelow: 0.6,
          },
        },
      },
    })

    const section = await screen.findByRole('region', { name: 'Nên luyện thêm' })
    expect(within(section).getAllByRole('listitem')).toHaveLength(3)
    expect(section).toHaveTextContent('Short answer')
    expect(section).not.toHaveTextContent('Diagram label completion')
  })

  it('guides a new learner to import a PDF first (AC2)', async () => {
    setup({ 'GET /api/exams': { body: { data: [] } } })

    const section = await screen.findByRole('region', { name: 'Bắt đầu trong 3 bước' })
    expect(within(section).getByRole('link', { name: 'Tải đề Reading lên' })).toHaveAttribute(
      'href',
      '/imports/new',
    )
  })

  it('stops on an error with a retry instead of requesting again and again', async () => {
    const { requests } = mockFetch({
      'GET /api/me': loggedIn,
      'GET /api/exams': anExam,
      'GET /api/imports': [{ status: 500, body: {} }, { body: { data: [] } }],
      'GET /api/attempts/in-progress': { body: { data: [] } },
      'GET /api/stats/mastery': noWeaknesses,
      'GET /api/stats/writing-criteria': noCriteria,
    })
    const { user } = renderApp('/')

    const error = await screen.findByRole('alert')
    await pause()
    expect(importRequests(requests)).toBe(1)

    await user.click(within(error).getByRole('button', { name: 'Thử lại' }))
    await waitFor(() => {
      expect(screen.queryByRole('alert')).not.toBeInTheDocument()
    })
    const afterRetry = importRequests(requests)
    await pause()
    expect(importRequests(requests)).toBe(afterRetry)
  })
})
