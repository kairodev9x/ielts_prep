import { act, screen, waitFor, within } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AUTOSAVE_DELAY_MS, RETRY_DELAYS_MS } from '@/features/practice/hooks/useAnswerAutosave'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { attemptFixture } from '@/test/practiceFixtures'
import { renderApp } from '@/test/renderApp'
import { type Attempt } from '@/types/api/practice'

const loggedIn = { body: { data: learnerFixture } }
const scored = {
	body: { data: { id: 7, status: 'scored', rawScore: 3, questionCount: 6, band: null } },
}

function setup(attempt: Attempt, routes: Record<string, MockResponse | MockResponse[]> = {}) {
	const api = mockFetch({
		'GET /api/me': loggedIn,
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		'GET /api/attempts/7': { body: { data: attempt } },
		'POST /api/attempts/7/submit': scored,
		...routes,
	})
	const app = renderApp('/attempts/7', { advanceTimers: (ms) => vi.advanceTimersByTime(ms) })
	return { ...api, ...app }
}

function savedAnswer(questionId: number, answer: string): MockResponse {
	return { body: { data: { questionId, answer, savedAt: '2026-10-22T09:01:00+00:00' } } }
}

function puts(requests: { method: string; path: string; body: unknown }[]) {
	return requests
		.filter((request) => request.method === 'PUT')
		.map((request) => [request.path, request.body])
}

// SPEC US-30, US-31 (S-30).
describe('taking an attempt', () => {
	beforeEach(() => {
		vi.useFakeTimers({ shouldAdvanceTime: true })
		vi.setSystemTime(new Date('2026-10-22T09:00:00Z'))
	})

	afterEach(() => {
		vi.useRealTimers()
	})

	it('shows the passage beside the questions, each answered the way its type needs (AC1, AC2)', async () => {
		setup(attemptFixture())

		expect(await screen.findByRole('article', { name: 'Passage 1: bài đọc' })).toHaveTextContent(
			'Bees are thriving in cities.',
		)
		expect(
			within(screen.getByRole('group', { name: 'Câu 1' }))
				.getAllByRole('radio')
				.map((radio) => radio.getAttribute('value')),
		).toEqual(['TRUE', 'FALSE', 'NOT GIVEN'])
		expect(screen.getByRole('textbox', { name: 'Câu 3' })).toHaveAccessibleDescription(
			'Tối đa 2 từ.',
		)
		expect(
			within(screen.getByRole('combobox', { name: 'Câu 4' }))
				.getAllByRole('option')
				.map((option) => option.textContent),
		).toEqual(['— Chọn —', 'i. A rapid rise in rooftop hives', 'ii. Why towns can suit bees'])
		expect(screen.getByRole('group', { name: 'Câu 5 và 6: chọn 2 đáp án' })).toBeInTheDocument()
	})

	it('saves an answer a second after the learner stops typing (AC3)', async () => {
		const { requests, user } = setup(attemptFixture(), {
			'PUT /api/attempts/7/answers/3': savedAnswer(3, 'roofs'),
		})

		await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'roofs')
		expect(puts(requests)).toEqual([])

		await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_DELAY_MS))

		await waitFor(() => {
			expect(puts(requests)).toEqual([['/api/attempts/7/answers/3', { answer: 'roofs' }]])
		})
		expect(await screen.findByText('Đã lưu')).toBeInTheDocument()
	})

	it('tries a save again on its own after a network or server failure (SPEC §8)', async () => {
		const { requests, user } = setup(attemptFixture(), {
			'PUT /api/attempts/7/answers/3': [
				{ status: 503, body: { message: 'Service Unavailable' } },
				savedAnswer(3, 'roofs'),
			],
		})

		await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'roofs')
		await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_DELAY_MS))
		expect(await screen.findByText('Mất kết nối — đang thử lưu lại…')).toBeInTheDocument()

		await act(() => vi.advanceTimersByTimeAsync(RETRY_DELAYS_MS[0]))

		expect(await screen.findByText('Đã lưu')).toBeInTheDocument()
		expect(puts(requests)).toEqual([
			['/api/attempts/7/answers/3', { answer: 'roofs' }],
			['/api/attempts/7/answers/3', { answer: 'roofs' }],
		])
	})

	it('stores the two ticked letters one per question, in order (AC2)', async () => {
		const { requests, user } = setup(attemptFixture(), {
			'PUT /api/attempts/7/answers/5': savedAnswer(5, 'A'),
			'PUT /api/attempts/7/answers/6': savedAnswer(6, 'C'),
		})
		const group = await screen.findByRole('group', { name: 'Câu 5 và 6: chọn 2 đáp án' })

		await user.click(within(group).getByRole('checkbox', { name: /^C\./ }))
		await user.click(within(group).getByRole('checkbox', { name: /^A\./ }))
		expect(within(group).getByRole('checkbox', { name: /^B\./ })).toBeDisabled()
		await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_DELAY_MS))

		await waitFor(() => {
			expect(puts(requests)).toEqual(
				expect.arrayContaining([
					['/api/attempts/7/answers/5', { answer: 'A' }],
					['/api/attempts/7/answers/6', { answer: 'C' }],
				]),
			)
		})
	})

	it('reopens with the saved answers, marked in the navigator (AC3, AC4)', async () => {
		setup(
			attemptFixture({
				answers: [
					{ questionId: 1, answer: 'FALSE', savedAt: '2026-10-22T09:01:00+00:00' },
					{ questionId: 3, answer: 'roofs', savedAt: '2026-10-22T09:02:00+00:00' },
				],
			}),
		)

		expect(await screen.findByRole('textbox', { name: 'Câu 3' })).toHaveValue('roofs')
		expect(
			within(screen.getByRole('group', { name: 'Câu 1' })).getByRole('radio', { name: 'FALSE' }),
		).toBeChecked()
		const navigator = screen.getByRole('navigation', { name: 'Danh sách câu hỏi' })
		expect(within(navigator).getByText('Đã trả lời 2/6')).toBeInTheDocument()
		expect(within(navigator).getByRole('button', { name: 'Câu 1, đã trả lời' })).toBeInTheDocument()
		expect(within(navigator).getByRole('button', { name: 'Câu 2' })).toBeInTheDocument()
	})

	it('confirms before submitting, naming the unanswered questions, then shows the result (AC5)', async () => {
		const { requests, user, router } = setup(
			attemptFixture({
				answers: [{ questionId: 1, answer: 'FALSE', savedAt: '2026-10-22T09:01:00+00:00' }],
			}),
			{ 'GET /api/attempts/7/result': { status: 404, body: {} } },
		)

		await user.click(await screen.findByRole('button', { name: 'Nộp bài' }))
		const dialog = screen.getByRole('dialog', { name: 'Nộp bài?' })
		expect(dialog).toHaveTextContent('Còn 5 câu chưa trả lời.')

		await user.click(within(dialog).getByRole('button', { name: 'Huỷ' }))
		expect(requests.some((request) => request.path === '/api/attempts/7/submit')).toBe(false)

		await user.click(screen.getByRole('button', { name: 'Nộp bài' }))
		await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Nộp bài' }))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/attempts/7/result')
		})
	})

	it('saves what was just typed before submitting', async () => {
		const { requests, user } = setup(attemptFixture(), {
			'PUT /api/attempts/7/answers/3': savedAnswer(3, 'roofs'),
		})
		await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'roofs')

		await user.click(screen.getByRole('button', { name: 'Nộp bài' }))
		await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Nộp bài' }))

		await waitFor(() => {
			expect(requests.some((request) => request.path === '/api/attempts/7/submit')).toBe(true)
		})
		const order = requests.map((request) => `${request.method} ${request.path}`)
		expect(order.indexOf('PUT /api/attempts/7/answers/3')).toBeLessThan(
			order.indexOf('POST /api/attempts/7/submit'),
		)
	})

	describe('pausing a Practice attempt (US-33)', () => {
		const home = {
			'GET /api/exams': { body: { data: [] } },
			'GET /api/imports': { body: { data: [] } },
			'GET /api/attempts/in-progress': { body: { data: [] } },
		}

		it('saves what was just typed, then goes home saying the answers are kept (AC1)', async () => {
			const { requests, user, router } = setup(attemptFixture(), {
				'PUT /api/attempts/7/answers/3': savedAnswer(3, 'roofs'),
				...home,
			})
			await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'roofs')

			await user.click(screen.getByRole('button', { name: 'Tạm dừng' }))

			await waitFor(() => {
				expect(router.state.location.pathname).toBe('/')
			})
			expect(
				await screen.findByText(
					'Đã lưu bài làm. Bấm Tiếp tục ở mục bài đang làm khi bạn muốn làm tiếp.',
				),
			).toBeInTheDocument()
			expect(puts(requests)).toEqual([['/api/attempts/7/answers/3', { answer: 'roofs' }]])
			expect(requests.some((request) => request.path === '/api/attempts/7/submit')).toBe(false)
		})

		it('stays on the attempt when an answer cannot be saved (AC3)', async () => {
			const { user, router } = setup(attemptFixture(), {
				'PUT /api/attempts/7/answers/3': {
					status: 422,
					body: { message: 'Invalid.', errors: { answer: ['Invalid.'] } },
				},
			})
			await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'roofs')

			await user.click(screen.getByRole('button', { name: 'Tạm dừng' }))

			expect(
				await screen.findByText(
					'Chưa lưu được hết câu trả lời nên chưa thể tạm dừng. Kiểm tra kết nối rồi thử lại.',
				),
			).toBeInTheDocument()
			expect(router.state.location.pathname).toBe('/attempts/7')
			expect(screen.getByRole('textbox', { name: 'Câu 3' })).toHaveValue('roofs')
		})

		it('is not offered in a test, whose clock keeps running (AC4)', async () => {
			setup(attemptFixture({ mode: 'test', deadline: '2026-10-22T10:00:00+00:00' }))

			await screen.findByRole('button', { name: 'Nộp bài' })
			expect(screen.queryByRole('button', { name: 'Tạm dừng' })).not.toBeInTheDocument()
		})
	})

	it('counts down to the server deadline, reminds, and submits when time is up (US-31)', async () => {
		const { requests, router } = setup(
			attemptFixture({ mode: 'test', deadline: '2026-10-22T09:10:30+00:00' }),
		)

		expect(await screen.findByText('10:30')).toBeInTheDocument()

		await act(() => vi.advanceTimersByTimeAsync(31_000))
		expect(screen.getByText('Còn 10 phút.')).toBeInTheDocument()

		await act(() => vi.advanceTimersByTimeAsync(9 * 60_000))
		expect(screen.getByText('Còn 1 phút. Bài sẽ tự nộp khi hết giờ.')).toBeInTheDocument()

		await act(() => vi.advanceTimersByTimeAsync(60_000))
		await waitFor(() => {
			expect(requests.some((request) => request.path === '/api/attempts/7/submit')).toBe(true)
		})
		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/attempts/7/result')
		})
	})

	it('goes to the result when the server says the attempt is closed', async () => {
		const { user, router } = setup(
			attemptFixture({ mode: 'test', deadline: '2026-10-22T09:30:00+00:00' }),
			{
				'PUT /api/attempts/7/answers/3': {
					status: 409,
					body: { error: { code: 'attempt_deadline_passed', message: 'x', details: {} } },
				},
			},
		)

		await user.type(await screen.findByRole('textbox', { name: 'Câu 3' }), 'late')
		await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_DELAY_MS))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/attempts/7/result')
		})
	})

	it('sends a finished attempt straight to its result', async () => {
		const { router } = setup(attemptFixture({ status: 'scored' }))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/attempts/7/result')
		})
	})
})
