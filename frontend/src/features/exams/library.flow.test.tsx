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
		attemptCount: 0,
		lastBand: null,
		inProgressAttemptId: null,
		...overrides,
	}
}

function setup(exams: ExamSummary[], routes: Record<string, MockResponse | MockResponse[]> = {}) {
	const api = mockFetch({
		'GET /api/me': loggedIn,
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		'GET /api/exams': { body: { data: exams } },
		'GET /api/exams?archived=1': { body: { data: [] } },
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

	it('shows how often each exam was done and its latest band (AC1)', async () => {
		setup([
			exam({ id: 1, title: 'Done before', publishedVersionId: 12, attemptCount: 3, lastBand: 7 }),
			exam({ id: 2, title: 'Practised only', publishedVersionId: 13, attemptCount: 1 }),
			exam({ id: 3, title: 'Never done', publishedVersionId: 14 }),
		])

		expect(await screen.findByRole('article', { name: 'Done before' })).toHaveTextContent(
			'Đã làm 3 lần · Band gần nhất 7.0',
		)
		const practised = screen.getByRole('article', { name: 'Practised only' })
		expect(practised).toHaveTextContent('Đã làm 1 lần')
		expect(practised).not.toHaveTextContent('Band gần nhất')
		expect(screen.getByRole('article', { name: 'Never done' })).toHaveTextContent(
			'Chưa làm lần nào',
		)
	})

	it('offers to continue an attempt in progress (AC3)', async () => {
		setup([
			exam({ id: 1, title: 'Half done', publishedVersionId: 12, inProgressAttemptId: 7 }),
			exam({ id: 2, title: 'Not started', publishedVersionId: 13 }),
		])

		const halfDone = await screen.findByRole('article', { name: 'Half done' })
		expect(within(halfDone).getByRole('link', { name: 'Tiếp tục' })).toHaveAttribute(
			'href',
			'/attempts/7',
		)
		const notStarted = screen.getByRole('article', { name: 'Not started' })
		expect(within(notStarted).queryByRole('link', { name: 'Tiếp tục' })).not.toBeInTheDocument()
	})

	it('opens a published exam read-only, then its existing draft for edits (US-23 AC1)', async () => {
		const { user, router } = setup(
			[exam({ id: 2, title: 'Published exam', publishedVersionId: 12, draftVersionId: 13 })],
			{
				'GET /api/exam-versions/12': {
					body: {
						data: readingDraftFixture({
							state: 'published',
							publishedAt: '2026-10-22T10:00:00+00:00',
						}),
					},
				},
				// A draft exists already: the server answers 200 with it rather than a new one.
				'POST /api/exam-versions/12/new-version': {
					body: { data: readingDraftFixture({ id: 13, number: 2 }) },
				},
			},
		)

		const published = await screen.findByRole('article', { name: 'Published exam' })
		await user.click(within(published).getByRole('link', { name: 'Xem đề' }))

		expect(await screen.findByText(/Đã publish · phiên bản 1/)).toBeInTheDocument()
		expect(screen.getAllByLabelText('Nội dung passage')[0]).toBeDisabled()
		await user.click(screen.getByRole('button', { name: 'Tạo phiên bản mới' }))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/exam-versions/13/review')
		})
	})

	it('links an exam done before to its attempts in the history (US-23 AC2)', async () => {
		setup([
			exam({ id: 3, title: 'Done before', publishedVersionId: 12, attemptCount: 2 }),
			exam({ id: 4, title: 'Never done', publishedVersionId: 13 }),
		])

		const done = await screen.findByRole('article', { name: 'Done before' })
		expect(within(done).getByRole('link', { name: 'Xem các lần làm' })).toHaveAttribute(
			'href',
			'/attempts?examId=3',
		)
		const never = screen.getByRole('article', { name: 'Never done' })
		expect(within(never).queryByRole('link', { name: 'Xem các lần làm' })).not.toBeInTheDocument()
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
