import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type ExamSummary } from '@/types/api/exams'

function exam(overrides: Partial<ExamSummary>): ExamSummary {
	return {
		id: 1,
		title: 'Cambridge 18 – Test 1',
		module: 'academic',
		skill: 'reading',
		publishedVersionId: 12,
		draftVersionId: null,
		attemptCount: 0,
		lastBand: null,
		inProgressAttemptId: null,
		...overrides,
	}
}

const list = (exams: ExamSummary[]): MockResponse => ({ body: { data: exams } })

function setup(routes: Record<string, MockResponse | MockResponse[]>) {
	const api = mockFetch({
		'GET /api/me': { body: { data: learnerFixture } },
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		...routes,
	})
	return { ...api, ...renderApp('/exams') }
}

// SPEC US-21, US-22 on S-20.
describe('library management', () => {
	it('renames an exam and shows the new title (US-21)', async () => {
		const { requests, user } = setup({
			'GET /api/exams': [
				list([exam({ title: 'Old title' })]),
				list([exam({ title: 'New title' })]),
			],
			'GET /api/exams?archived=1': list([]),
			'PUT /api/exams/1': { status: 204 },
		})

		const item = await screen.findByRole('article', { name: 'Old title' })
		await user.click(within(item).getByRole('button', { name: 'Đổi tên đề Old title' }))
		const field = within(item).getByLabelText(/^Tên đề/)
		expect(field).toHaveValue('Old title')
		await user.clear(field)
		await user.type(field, '  New title ')
		await user.click(within(item).getByRole('button', { name: 'Lưu tên' }))

		expect(await screen.findByRole('article', { name: 'New title' })).toBeInTheDocument()
		expect(screen.queryByLabelText(/^Tên đề/)).not.toBeInTheDocument()
		expect(requests.find((request) => request.method === 'PUT')?.body).toEqual({
			title: 'New title',
		})
	})

	it('needs a title before renaming (US-21 AC1)', async () => {
		const { requests, user } = setup({
			'GET /api/exams': list([exam({ title: 'Old title' })]),
			'GET /api/exams?archived=1': list([]),
		})

		const item = await screen.findByRole('article', { name: 'Old title' })
		await user.click(within(item).getByRole('button', { name: 'Đổi tên đề Old title' }))
		await user.clear(within(item).getByLabelText(/^Tên đề/))
		await user.click(within(item).getByRole('button', { name: 'Lưu tên' }))

		expect(await within(item).findByText('Vui lòng nhập tên đề.')).toBeInTheDocument()
		expect(requests.some((request) => request.method === 'PUT')).toBe(false)
	})

	it('archives an exam after confirming, and it moves to the archived list (US-22 AC1–AC2)', async () => {
		const hidden = exam({ id: 2, title: 'Old test', attemptCount: 2 })
		const { requests, user } = setup({
			'GET /api/exams': [
				list([exam({ title: 'Kept test' }), hidden]),
				list([exam({ title: 'Kept test' })]),
			],
			'GET /api/exams?archived=1': [list([]), list([hidden])],
			'POST /api/exams/2/archive': { status: 204 },
			'GET /api/recommendations': list([]),
		})

		const item = await screen.findByRole('article', { name: 'Old test' })
		expect(screen.queryByRole('button', { name: /Đề đã ẩn/ })).not.toBeInTheDocument()
		await user.click(within(item).getByRole('button', { name: 'Ẩn đề Old test' }))
		const dialog = screen.getByRole('dialog', { name: 'Ẩn đề này?' })
		expect(dialog).toHaveTextContent('Lịch sử làm bài, band và thống kê vẫn giữ nguyên')
		await user.click(within(dialog).getByRole('button', { name: 'Ẩn đề' }))

		const toggle = await screen.findByRole('button', { name: 'Đề đã ẩn (1)' })
		await waitFor(() => {
			expect(screen.queryByRole('article', { name: 'Old test' })).not.toBeInTheDocument()
		})
		expect(toggle).toHaveAttribute('aria-expanded', 'false')
		await user.click(toggle)
		expect(await screen.findByRole('article', { name: 'Old test' })).toHaveTextContent(
			'Đã làm 2 lần',
		)
		expect(requests.some((request) => request.path === '/api/exams/2/archive')).toBe(true)
	})

	it('cancelling the confirmation keeps the exam', async () => {
		const { requests, user } = setup({
			'GET /api/exams': list([exam({ title: 'Kept test' })]),
			'GET /api/exams?archived=1': list([]),
		})

		const item = await screen.findByRole('article', { name: 'Kept test' })
		await user.click(within(item).getByRole('button', { name: 'Ẩn đề Kept test' }))
		await user.click(
			within(screen.getByRole('dialog', { name: 'Ẩn đề này?' })).getByRole('button', {
				name: 'Huỷ',
			}),
		)

		expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
		expect(requests.some((request) => request.method === 'POST')).toBe(false)
	})

	it('restores an archived exam to the library (US-22 AC2)', async () => {
		const hidden = exam({ id: 2, title: 'Old test' })
		const { user } = setup({
			'GET /api/exams': [list([]), list([hidden])],
			'GET /api/exams?archived=1': [list([hidden]), list([])],
			'POST /api/exams/2/restore': { status: 204 },
			'GET /api/recommendations': list([]),
		})

		await user.click(await screen.findByRole('button', { name: 'Đề đã ẩn (1)' }))
		await user.click(screen.getByRole('button', { name: 'Hiện lại' }))

		expect(await screen.findByRole('button', { name: 'Thi thử 60 phút' })).toBeInTheDocument()
		await waitFor(() => {
			expect(screen.queryByRole('button', { name: /Đề đã ẩn/ })).not.toBeInTheDocument()
		})
	})
})
