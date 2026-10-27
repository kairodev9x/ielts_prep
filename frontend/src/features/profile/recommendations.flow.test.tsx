import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { attemptFixture } from '@/test/practiceFixtures'
import { renderApp } from '@/test/renderApp'
import { type PracticeRecommendation, type RecommendedPassage } from '@/types/api/stats'

const loggedIn = { body: { data: learnerFixture } }
const noWeaknesses = {
	body: {
		data: { questionTypes: [], weaknesses: [], window: 20, minSampleSize: 8, weaknessBelow: 0.6 },
	},
}
const started = {
	status: 201,
	body: { data: { id: 7, status: 'in_progress', rawScore: null, questionCount: null, band: null } },
}

function passage(overrides: Partial<RecommendedPassage>): RecommendedPassage {
	return {
		examId: 1,
		examTitle: 'Cambridge 18 – Test 1',
		examVersionId: 12,
		sectionId: 2,
		position: 2,
		title: null,
		questionCount: 6,
		lastPractisedAt: null,
		...overrides,
	}
}

const recommendations: PracticeRecommendation[] = [
	{
		questionType: 'matching_headings',
		mastery: 0.35,
		sampleSize: 20,
		passages: [
			passage({ sectionId: 2, title: 'The history of glass' }),
			passage({
				examId: 3,
				examTitle: 'Cambridge 17 – Test 2',
				examVersionId: 30,
				sectionId: 31,
				position: 1,
				questionCount: 5,
				lastPractisedAt: '2026-10-01T08:30:00+00:00',
			}),
		],
	},
	{ questionType: 'short_answer', mastery: 0.5, sampleSize: 10, passages: [] },
]

function setup(path: string, routes: Record<string, MockResponse> = {}) {
	const mocks = mockFetch({
		'GET /api/me': loggedIn,
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		'GET /api/recommendations': { body: { data: recommendations } },
		// S-50 panels
		'GET /api/stats/mastery': noWeaknesses,
		'GET /api/stats/reading-bands': { body: { data: [] } },
		'GET /api/stats/writing-criteria': {
			body: { data: { criteria: [], window: 5, minEssays: 3, gap: 0.5 } },
		},
		'GET /api/stats/writing-bands': { body: { data: [] } },
		// S-00 sections
		'GET /api/exams': {
			body: {
				data: [
					{
						id: 1,
						title: 'Cambridge 18 – Test 1',
						module: 'academic',
						skill: 'reading',
						publishedVersionId: 12,
						draftVersionId: null,
						attemptCount: 1,
						lastBand: null,
						inProgressAttemptId: null,
					},
				],
			},
		},
		'GET /api/imports': { body: { data: [] } },
		'GET /api/attempts/in-progress': { body: { data: [] } },
		...routes,
	})
	return { ...mocks, ...renderApp(path) }
}

async function suggestions() {
	return screen.findByRole('region', { name: 'Gợi ý luyện tập' })
}

// SPEC US-51.
describe('practice recommendations', () => {
	it('lists the passages of each weak type, weakest type first, with the numbers behind them (AC1, AC3)', async () => {
		setup('/stats')

		const section = await suggestions()
		expect(
			within(section)
				.getAllByRole('heading', { level: 3 })
				.map((heading) => heading.textContent),
		).toEqual(['Matching headings', 'Short answer'])
		const headings = within(section).getByRole('article', { name: 'Matching headings' })
		expect(headings).toHaveTextContent('35% đúng · 20 câu')

		const items = within(headings).getAllByRole('listitem')
		expect(items.map((item) => item.textContent)).toEqual([
			expect.stringContaining('Passage 2 · The history of glass6 câu dạng này · Chưa làm'),
			expect.stringContaining('Passage 15 câu dạng này · Làm gần nhất 01/10/2026'),
		])
		expect(items[1]).toHaveTextContent('Cambridge 17 – Test 2')
	})

	it('starts a practice attempt on the passage and opens it (AC3)', async () => {
		const { requests, user, router } = setup('/stats', {
			'POST /api/attempts': started,
			'GET /api/attempts/7': { body: { data: attemptFixture() } },
		})

		const section = await suggestions()
		await user.click(
			within(section).getByRole('button', {
				name: 'Luyện passage này',
				description: /The history of glass/,
			}),
		)

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/attempts/7')
		})
		expect(
			requests.find((request) => request.method === 'POST' && request.path === '/api/attempts')
				?.body,
		).toEqual({ examVersionId: 12, mode: 'practice', sectionId: 2 })
	})

	it('says why it cannot start', async () => {
		const { user } = setup('/stats', {
			'POST /api/attempts': {
				status: 404,
				body: { error: { code: 'not_found', message: 'Not found.', details: {} } },
			},
		})

		const section = await suggestions()
		await user.click(
			within(section).getByRole('button', {
				name: 'Luyện passage này',
				description: /The history of glass/,
			}),
		)

		expect(await within(section).findByRole('alert')).toBeInTheDocument()
	})

	it('points to importing when no exam has the weak type (AC4)', async () => {
		setup('/stats')

		const shortAnswer = within(await suggestions()).getByRole('article', { name: 'Short answer' })
		expect(shortAnswer).toHaveTextContent('Chưa có đề nào có dạng câu này.')
		expect(within(shortAnswer).getByRole('link', { name: 'Import thêm đề' })).toHaveAttribute(
			'href',
			'/imports/new',
		)
	})

	it('is not shown without a Reading weakness (AC5)', async () => {
		setup('/stats', { 'GET /api/recommendations': { body: { data: [] } } })

		expect(await screen.findByText('Chưa có bài thi thử nào')).toBeInTheDocument()
		expect(screen.queryByRole('region', { name: 'Gợi ý luyện tập' })).not.toBeInTheDocument()
	})

	it('offers a retry when recommendations fail to load on S-50', async () => {
		setup('/stats', {
			'GET /api/recommendations': {
				status: 500,
				body: { error: { code: 'server_error', message: 'Boom', details: {} } },
			},
		})

		expect(await screen.findByRole('button', { name: 'Thử lại' })).toBeInTheDocument()
	})

	it('shows only the best passage of each weak type on the home page (AC5)', async () => {
		setup('/')

		const section = await suggestions()
		const headings = within(section).getByRole('article', { name: 'Matching headings' })
		expect(within(headings).getAllByRole('listitem')).toHaveLength(1)
		expect(headings).toHaveTextContent('The history of glass')
		expect(headings).not.toHaveTextContent('Cambridge 17 – Test 2')
	})
})
