import { act, screen, waitFor, within } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { GRADING_POLL_INTERVAL_MS } from '@/features/writing/api/queries'
import { ESSAY_DRAFT_KEY } from '@/features/writing/components/EssayForm'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type WritingSubmission } from '@/types/api/writing'

const loggedIn = { body: { data: learnerFixture } }

function submissionFixture(overrides: Partial<WritingSubmission> = {}): WritingSubmission {
  return {
    id: 4,
    prompt: 'Some people think governments should spend more on public transport.',
    essay: 'Public transport matters more than new roads in big cities.',
    wordCount: 10,
    status: 'graded',
    overallBand: 6.5,
    criteria: [
      {
        criterion: 'task_response',
        band: 7,
        feedback: 'Quan điểm rõ ràng nhưng cần thêm ví dụ.',
        issues: [
          {
            excerpt: 'matters more',
            suggestion: 'is more important',
            explanation: 'Tự nhiên hơn.',
          },
        ],
      },
      { criterion: 'coherence_cohesion', band: 6.5, feedback: 'Bố cục hợp lý.', issues: [] },
      { criterion: 'lexical_resource', band: 6.5, feedback: 'Từ vựng đủ dùng.', issues: [] },
      { criterion: 'grammatical_range', band: 6, feedback: 'Còn lỗi mạo từ.', issues: [] },
    ],
    failureCode: null,
    submittedAt: '2026-10-27T09:00:00+00:00',
    gradedAt: '2026-10-27T09:01:00+00:00',
    ...overrides,
  }
}

function setup(path: string, routes: Record<string, MockResponse | MockResponse[]> = {}) {
  const api = mockFetch({
    'GET /api/me': loggedIn,
    'GET /sanctum/csrf-cookie': csrfCookieRoute,
    ...routes,
  })
  return { ...api, ...renderApp(path, { advanceTimers: (ms) => vi.advanceTimersByTime(ms) }) }
}

beforeEach(() => {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  window.localStorage.clear()
})

afterEach(() => {
  vi.useRealTimers()
})

// SPEC US-40 (S-40).
describe('writing an essay', () => {
  it('counts words as the learner types and warns under 250 without blocking (AC1)', async () => {
    const { user, requests, router } = setup('/writing/new', {
      'POST /api/writing-submissions': {
        status: 201,
        body: {
          data: submissionFixture({
            status: 'submitted',
            criteria: null,
            overallBand: null,
            gradedAt: null,
          }),
        },
      },
      'GET /api/writing-submissions/4': {
        body: {
          data: submissionFixture({
            status: 'submitted',
            criteria: null,
            overallBand: null,
            gradedAt: null,
          }),
        },
      },
    })

    await user.type(await screen.findByLabelText(/Đề bài/), 'Discuss both views.')
    await user.type(screen.getByLabelText(/Bài viết/), 'Public transport  matters more.')

    expect(screen.getByText('4 từ')).toBeInTheDocument()
    expect(
      screen.getByText(/Bài viết mới có 4 từ\. IELTS yêu cầu ít nhất 250 từ/),
    ).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Nộp bài để chấm' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/writing/4')
    })
    expect(requests.find((request) => request.method === 'POST')?.body).toEqual({
      prompt: 'Discuss both views.',
      essay: 'Public transport  matters more.',
    })
    expect(window.localStorage.getItem(ESSAY_DRAFT_KEY)).toBeNull()
  })

  it('asks for the question and the essay before sending', async () => {
    const { user, requests } = setup('/writing/new')

    await user.click(await screen.findByRole('button', { name: 'Nộp bài để chấm' }))

    expect(screen.getByText('Nhập đề bài Task 2.')).toBeInTheDocument()
    expect(screen.getByLabelText(/Đề bài/)).toHaveFocus()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('keeps the draft in the browser across a reload (AC3)', async () => {
    const first = setup('/writing/new')
    await first.user.type(await screen.findByLabelText(/Bài viết/), 'My unfinished essay')
    await act(() => vi.advanceTimersByTimeAsync(600))
    first.unmount()

    setup('/writing/new')

    expect(await screen.findByLabelText(/Bài viết/)).toHaveValue('My unfinished essay')
  })

  it('offers a 40-minute timer that only shows the time (AC2)', async () => {
    const { user } = setup('/writing/new')

    await user.click(await screen.findByRole('button', { name: 'Bật đồng hồ 40 phút' }))
    expect(screen.getByText('40:00')).toBeInTheDocument()

    await act(() => vi.advanceTimersByTimeAsync(40 * 60_000))
    expect(
      screen.getByText(/Hết 40 phút\. Bạn vẫn có thể viết tiếp và nộp bài\./),
    ).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Nộp bài để chấm' })).toBeEnabled()
  })
})

// SPEC US-40 AC4, US-41 (S-41).
describe('writing result', () => {
  it('shows "Đang chấm" and refreshes until the bands arrive (US-40 AC4)', async () => {
    setup('/writing/4', {
      'GET /api/writing-submissions/4': [
        {
          body: {
            data: submissionFixture({
              status: 'grading',
              criteria: null,
              overallBand: null,
              gradedAt: null,
            }),
          },
        },
        { body: { data: submissionFixture() } },
      ],
    })

    expect(await screen.findByText('Đang chấm bài…')).toBeInTheDocument()
    await act(() => vi.advanceTimersByTimeAsync(GRADING_POLL_INTERVAL_MS))

    expect(await screen.findByText('Band ước lượng')).toBeInTheDocument()
  })

  it('shows the overall band, each criterion with its feedback and quoted issues, and the AI note (US-41)', async () => {
    setup('/writing/4', {
      'GET /api/writing-submissions/4': { body: { data: submissionFixture() } },
    })

    const overall = (await screen.findByText('Band ước lượng')).nextElementSibling
    expect(overall).toHaveTextContent('6.5')
    const taskResponse = screen.getByRole('region', { name: 'Task Response' })
    expect(
      within(taskResponse).getByText('Quan điểm rõ ràng nhưng cần thêm ví dụ.'),
    ).toBeInTheDocument()
    expect(within(taskResponse).getByText('matters more')).toBeInTheDocument()
    expect(within(taskResponse).getByText('is more important')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'Grammatical Range & Accuracy' })).toHaveTextContent(
      '6.0',
    )
    expect(screen.getByText(/không phải điểm chính thức/)).toBeInTheDocument()
  })

  it('explains a failed grading and grades again (US-40 AC4)', async () => {
    const failed = submissionFixture({
      status: 'failed',
      failureCode: 'grading_error',
      criteria: null,
      overallBand: null,
      gradedAt: null,
    })
    const { user, requests } = setup('/writing/4', {
      'GET /api/writing-submissions/4': { body: { data: failed } },
      'POST /api/writing-submissions/4/retry': {
        body: { data: { ...failed, status: 'grading', failureCode: null } },
      },
    })

    expect(
      await screen.findByText('Dịch vụ AI đang gặp sự cố. Vui lòng chấm lại sau ít phút.'),
    ).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Chấm lại' }))

    expect(await screen.findByText('Đang chấm bài…')).toBeInTheDocument()
    expect(requests.some((request) => request.path === '/api/writing-submissions/4/retry')).toBe(
      true,
    )
  })
})

// SPEC US-42 (S-42).
describe('writing history', () => {
  it('lists the essays with date, question and band, and charts the trend', async () => {
    setup('/writing', {
      'GET /api/writing-submissions': {
        body: {
          data: [
            {
              id: 5,
              prompt: 'Newest question',
              wordCount: 270,
              status: 'grading',
              overallBand: null,
              submittedAt: '2026-10-27T09:00:00+00:00',
            },
            {
              id: 4,
              prompt: 'Older question',
              wordCount: 260,
              status: 'graded',
              overallBand: 6.5,
              submittedAt: '2026-10-25T09:00:00+00:00',
            },
          ],
        },
      },
      'GET /api/stats/writing-bands': {
        body: { data: [{ submissionId: 4, band: 6.5, gradedAt: '2026-10-25T09:01:00+00:00' }] },
      },
    })

    const links = await screen.findAllByRole('link', { name: /question/ })
    expect(links.map((link) => link.getAttribute('href'))).toEqual(['/writing/5', '/writing/4'])
    expect(links[0]).toHaveTextContent('Đang chấm')
    expect(links[1]).toHaveTextContent('6.5')
    expect(await screen.findByRole('group', { name: 'Biểu đồ band Writing' })).toBeInTheDocument()
  })

  it('invites a first essay', async () => {
    setup('/writing', {
      'GET /api/writing-submissions': { body: { data: [] } },
      'GET /api/stats/writing-bands': { body: { data: [] } },
    })

    expect(await screen.findByText('Chưa có bài viết nào')).toBeInTheDocument()
  })
})
