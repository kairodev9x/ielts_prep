import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { readingDraftFixture } from '@/test/examFixtures'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { attemptFixture } from '@/test/practiceFixtures'
import { renderApp } from '@/test/renderApp'
import { type ExamSummary } from '@/types/api/exams'

const loggedIn = { body: { data: learnerFixture } }

function exam(overrides: Partial<ExamSummary>): ExamSummary {
  return {
    id: 1,
    title: 'Cambridge 18 – Test 1',
    module: 'academic',
    skill: 'reading',
    publishedVersionId: null,
    draftVersionId: null,
    ...overrides,
  }
}

function setup(exams: ExamSummary[], routes: Record<string, MockResponse | MockResponse[]> = {}) {
  const api = mockFetch({
    'GET /api/me': loggedIn,
    'GET /sanctum/csrf-cookie': csrfCookieRoute,
    'GET /api/exams': { body: { data: exams } },
    ...routes,
  })
  return { ...api, ...renderApp('/exams') }
}

const started = {
  status: 201,
  body: { data: { id: 7, status: 'in_progress', rawScore: null, questionCount: null, band: null } },
}

// SPEC US-20 (S-20).
describe('exam library', () => {
  it('offers review for a draft and practice or a test for a published exam (AC2)', async () => {
    setup([
      exam({ id: 1, title: 'Draft exam', draftVersionId: 5 }),
      exam({ id: 2, title: 'Published exam', publishedVersionId: 12 }),
    ])

    const draft = await screen.findByRole('article', { name: 'Draft exam' })
    expect(within(draft).getByRole('link', { name: 'Review' })).toHaveAttribute(
      'href',
      '/exam-versions/5/review',
    )
    expect(within(draft).queryByRole('button', { name: /Thi thử/ })).not.toBeInTheDocument()

    const published = screen.getByRole('article', { name: 'Published exam' })
    expect(within(published).getByRole('button', { name: 'Luyện tập' })).toBeInTheDocument()
    expect(within(published).getByRole('button', { name: 'Thi thử 60 phút' })).toBeInTheDocument()
    expect(within(published).queryByRole('link', { name: 'Review' })).not.toBeInTheDocument()
  })

  it('starts a test and opens it (US-31)', async () => {
    const { requests, user, router } = setup([exam({ publishedVersionId: 12 })], {
      'POST /api/attempts': started,
      'GET /api/attempts/7': {
        body: { data: attemptFixture({ mode: 'test', deadline: '2026-10-22T10:00:00+00:00' }) },
      },
    })

    await user.click(await screen.findByRole('button', { name: 'Thi thử 60 phút' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/attempts/7')
    })
    expect(
      requests.find((request) => request.method === 'POST' && request.path === '/api/attempts')
        ?.body,
    ).toEqual({
      examVersionId: 12,
      mode: 'test',
      sectionId: null,
    })
  })

  it('practises the passage the learner picks (US-30)', async () => {
    const { requests, user, router } = setup([exam({ publishedVersionId: 12 })], {
      'GET /api/exam-versions/12': { body: { data: readingDraftFixture({ state: 'published' }) } },
      'POST /api/attempts': started,
      'GET /api/attempts/7': { body: { data: attemptFixture() } },
    })

    await user.click(await screen.findByRole('button', { name: 'Luyện tập' }))
    await user.click(await screen.findByRole('button', { name: /Passage 2/ }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/attempts/7')
    })
    expect(
      requests.find((request) => request.method === 'POST' && request.path === '/api/attempts')
        ?.body,
    ).toEqual({
      examVersionId: 12,
      mode: 'practice',
      sectionId: 2,
    })
  })

  it('invites the learner to import an exam when there is none', async () => {
    setup([])

    expect(await screen.findByText('Chưa có đề nào')).toBeInTheDocument()
  })
})
