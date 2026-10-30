import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type ExamSummary } from '@/types/api/exams'
import { type AttemptHistoryItem } from '@/types/api/practice'

function attempt(overrides: Partial<AttemptHistoryItem>): AttemptHistoryItem {
	return {
		id: 7,
		examId: 1,
		examTitle: 'Cambridge 18 – Test 1',
		mode: 'test',
		sectionPosition: null,
		sectionTitle: null,
		rawScore: 31,
		questionCount: 40,
		band: 7,
		submittedAt: '2026-10-21T09:00:00+00:00',
		...overrides,
	}
}

function exam(id: number, title: string): ExamSummary {
	return {
		id,
		title,
		module: 'academic',
		skill: 'reading',
		publishedVersionId: id * 10,
		draftVersionId: null,
		attemptCount: 1,
		lastBand: null,
		inProgressAttemptId: null,
	}
}

const page = (attempts: AttemptHistoryItem[], nextPage: number | null = null): MockResponse => ({
	body: { data: { attempts, nextPage } },
})

function setup(path: string, routes: Record<string, MockResponse | MockResponse[]>) {
	const api = mockFetch({
		'GET /api/me': { body: { data: learnerFixture } },
		'GET /api/exams': { body: { data: [exam(1, 'Cambridge 18 – Test 1')] } },
		'GET /api/exams?archived=1': { body: { data: [exam(2, 'Old book')] } },
		...routes,
	})
	return { ...api, ...renderApp(path) }
}

async function rows(): Promise<HTMLElement[]> {
	return within(await screen.findByRole('list', { name: 'Các lần làm bài' })).getAllByRole(
		'listitem',
	)
}

function historyRequests(requests: { path: string }[]): string[] {
	return requests.map((request) => request.path).filter((path) => path.startsWith('/api/attempts'))
}

// SPEC US-34 (S-32).
describe('attempt history', () => {
	it('lists scored attempts with exam, mode, score and band, each opening its result (AC1–AC2)', async () => {
		const { router } = setup('/attempts', {
			'GET /api/attempts': page([
				attempt({ id: 8 }),
				attempt({
					id: 7,
					mode: 'practice',
					sectionPosition: 2,
					sectionTitle: 'Urban bees',
					rawScore: 9,
					questionCount: 13,
					band: null,
				}),
			]),
		})

		const [first, second] = await rows()
		expect(first).toHaveTextContent('Thi thử')
		expect(first).toHaveTextContent('31/40')
		expect(first).toHaveTextContent('Band 7.0')
		expect(second).toHaveTextContent('Luyện tập · Passage 2: Urban bees')
		expect(second).toHaveTextContent('9/13')
		expect(second).not.toHaveTextContent('Band')
		expect(within(second ?? document.body).getByRole('link')).toHaveAttribute(
			'href',
			'/attempts/7/result',
		)
		expect(router.state.location.pathname).toBe('/attempts')
		expect(screen.getByRole('link', { name: 'Lịch sử làm bài' })).toHaveAttribute(
			'aria-current',
			'page',
		)
	})

	it('filters by mode and keeps the filter in the URL (AC3)', async () => {
		const { requests, user, router } = setup('/attempts', {
			'GET /api/attempts': page([attempt({ id: 8 })]),
			'GET /api/attempts?mode=practice': page([]),
		})

		await screen.findByText('31/40')
		await user.selectOptions(screen.getByLabelText('Chế độ'), 'practice')

		expect(await screen.findByText('Không có lần làm nào khớp bộ lọc')).toBeInTheDocument()
		expect(router.state.location.search).toBe('?mode=practice')
		expect(historyRequests(requests)).toEqual(['/api/attempts', '/api/attempts?mode=practice'])

		await user.click(screen.getByRole('button', { name: 'Xoá bộ lọc' }))
		await waitFor(() => {
			expect(router.state.location.search).toBe('')
		})
	})

	it('opens filtered by the exam in the URL, archived exams included (AC3, AC5)', async () => {
		const { requests } = setup('/attempts?examId=2', {
			'GET /api/attempts?examId=2': page([attempt({ examId: 2, examTitle: 'Old book' })]),
		})

		expect(await screen.findByText('Old book', { selector: 'p' })).toBeInTheDocument()
		await waitFor(() => {
			expect(screen.getByLabelText('Đề')).toHaveDisplayValue('Old book (đã ẩn)')
		})
		expect(historyRequests(requests)).toEqual(['/api/attempts?examId=2'])
	})

	it('loads 20 more with "Xem thêm" until there are none (AC4)', async () => {
		const { user } = setup('/attempts', {
			'GET /api/attempts': page([attempt({ id: 9 })], 2),
			'GET /api/attempts?page=2': page([attempt({ id: 3, rawScore: 20 })]),
		})

		await screen.findByText('31/40')
		await user.click(screen.getByRole('button', { name: 'Xem thêm' }))

		expect(await screen.findByText('20/40')).toBeInTheDocument()
		expect(await rows()).toHaveLength(2)
		expect(screen.queryByRole('button', { name: 'Xem thêm' })).not.toBeInTheDocument()
	})

	it('keeps the rows shown when the next page fails', async () => {
		const { user } = setup('/attempts', {
			'GET /api/attempts': page([attempt({ id: 9 })], 2),
			'GET /api/attempts?page=2': { status: 500, body: { message: 'Server Error' } },
		})

		await screen.findByText('31/40')
		await user.click(screen.getByRole('button', { name: 'Xem thêm' }))

		expect(await screen.findByRole('alert')).toBeInTheDocument()
		expect(screen.getByText('31/40')).toBeInTheDocument()
	})

	it('points to the library when nothing was submitted yet', async () => {
		setup('/attempts', { 'GET /api/attempts': page([]) })

		expect(await screen.findByText('Chưa có bài nào đã nộp')).toBeInTheDocument()
		expect(screen.getByRole('link', { name: 'Chọn đề để làm' })).toHaveAttribute('href', '/exams')
	})
})
