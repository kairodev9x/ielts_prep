import { act, screen, waitFor, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { IMPORT_POLL_INTERVAL_MS } from '@/features/imports/api/queries'
import { importJobFixture } from '@/test/importFixtures'
import { csrfCookieRoute, learnerFixture, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

const loggedIn = { body: { data: learnerFixture } }

function list(...imports: ReturnType<typeof importJobFixture>[]) {
	return { body: { data: imports } }
}

function item(title: string): HTMLElement {
	return screen.getByRole('article', { name: title })
}

// SPEC US-11 (S-11).
describe('import list', () => {
	afterEach(() => {
		vi.useRealTimers()
	})

	it('shows each import with its date, state and tokens, newest first (AC1)', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/imports': list(
				importJobFixture({
					id: 2,
					title: 'Cambridge 19 – Test 2',
					status: 'failed',
					failureCode: 'invalid_ai_response',
					examVersionId: null,
					inputTokens: null,
					outputTokens: null,
				}),
				importJobFixture({ id: 1, title: 'Cambridge 18 – Test 1', status: 'succeeded' }),
			),
		})
		renderApp('/imports')

		const articles = await screen.findAllByRole('article')
		expect(articles.map((article) => within(article).getByRole('heading').textContent)).toEqual([
			'Cambridge 19 – Test 2',
			'Cambridge 18 – Test 1',
		])

		const done = item('Cambridge 18 – Test 1')
		expect(within(done).getByText('Xong')).toBeInTheDocument()
		expect(within(done).getByText('57.500 token')).toBeInTheDocument()
		expect(within(done).getByText('18–31')).toBeInTheDocument()
		expect(within(done).getByText(/22\/10\/2026/)).toBeInTheDocument()
		expect(within(item('Cambridge 19 – Test 2')).getByText('Lỗi')).toBeInTheDocument()
	})

	it('links a finished import to its draft review (AC4)', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/imports': list(importJobFixture({ status: 'succeeded', examVersionId: 12 })),
		})
		renderApp('/imports')

		expect(await screen.findByRole('link', { name: 'Review bản nháp' })).toHaveAttribute(
			'href',
			'/exam-versions/12/review',
		)
	})

	it('refreshes while an import is running and stops once none is (AC2)', async () => {
		vi.useFakeTimers({ shouldAdvanceTime: true })
		const { requests } = mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/imports': [
				list(importJobFixture({ status: 'extracting', examVersionId: null })),
				list(importJobFixture({ status: 'succeeded' })),
			],
		})
		renderApp('/imports')
		const listCalls = () => requests.filter((request) => request.path === '/api/imports').length

		expect(await screen.findByText('Đang extract')).toBeInTheDocument()
		expect(screen.getByText('1 import đang xử lý.')).toBeInTheDocument()

		await act(() => vi.advanceTimersByTimeAsync(IMPORT_POLL_INTERVAL_MS))
		expect(await screen.findByText('Xong')).toBeInTheDocument()
		expect(listCalls()).toBe(2)

		await act(() => vi.advanceTimersByTimeAsync(IMPORT_POLL_INTERVAL_MS * 3))
		expect(listCalls()).toBe(2)
	})

	it('explains a failure and retries it without a new upload (AC3)', async () => {
		const failed = importJobFixture({
			id: 4,
			status: 'failed',
			failureCode: 'unreadable_pdf',
			examVersionId: null,
		})
		const retried = { ...failed, status: 'extracting' as const, failureCode: null }
		const { requests, user } = {
			...mockFetch({
				'GET /api/me': loggedIn,
				'GET /sanctum/csrf-cookie': csrfCookieRoute,
				'GET /api/imports': [list(failed), list(retried)],
				'POST /api/imports/4/retry': { body: { data: retried } },
			}),
			...renderApp('/imports'),
		}

		expect(
			await screen.findByText('Không đọc được file PDF. Kiểm tra file rồi tải lên lại.'),
		).toBeInTheDocument()

		await user.click(screen.getByRole('button', { name: 'Thử lại' }))

		expect(await screen.findByText('Đang extract')).toBeInTheDocument()
		expect(screen.queryByRole('button', { name: 'Thử lại' })).not.toBeInTheDocument()
		expect(
			requests.filter((request) => request.method === 'POST').map((request) => request.path),
		).toEqual(['/api/imports/4/retry'])
	})

	it('says when a retry is refused because the import is no longer failed', async () => {
		const failed = importJobFixture({ id: 4, status: 'failed', examVersionId: null })
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'GET /api/imports': list(failed),
			'POST /api/imports/4/retry': {
				status: 409,
				body: { error: { code: 'import_not_retryable', message: 'Not failed.', details: {} } },
			},
		})
		const { user } = renderApp('/imports')

		await user.click(await screen.findByRole('button', { name: 'Thử lại' }))

		expect(
			await screen.findByText('Import này không còn ở trạng thái lỗi. Danh sách đã được cập nhật.'),
		).toBeInTheDocument()
	})

	it('deletes a failed import after confirming (AC5)', async () => {
		const failed = importJobFixture({
			id: 2,
			title: 'Broken scan',
			status: 'failed',
			failureCode: 'invalid_ai_response',
			examVersionId: null,
		})
		const { requests } = mockFetch({
			'GET /api/me': loggedIn,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'GET /api/imports': [list(failed), list()],
			'DELETE /api/imports/2': { status: 204 },
		})
		const { user } = renderApp('/imports')

		await user.click(await screen.findByRole('button', { name: 'Xoá import Broken scan' }))
		const dialog = screen.getByRole('dialog', { name: 'Xoá lượt import này?' })
		expect(dialog).toHaveTextContent('file PDF đã tải lên sẽ bị xoá')
		await user.click(within(dialog).getByRole('button', { name: 'Xoá' }))

		expect(await screen.findByText('Chưa có lượt import nào')).toBeInTheDocument()
		expect(requests.some((request) => request.method === 'DELETE')).toBe(true)
	})

	it('offers delete only on a failed import (AC5)', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/imports': list(
				importJobFixture({ id: 1, title: 'Done', status: 'succeeded' }),
				importJobFixture({ id: 2, title: 'Running', status: 'extracting', examVersionId: null }),
			),
		})
		renderApp('/imports')

		await screen.findByRole('article', { name: 'Done' })
		expect(screen.queryByRole('button', { name: /^Xoá import/ })).not.toBeInTheDocument()
	})

	it('invites the learner to upload when there are no imports', async () => {
		mockFetch({ 'GET /api/me': loggedIn, 'GET /api/imports': list() })
		renderApp('/imports')

		expect(await screen.findByText('Chưa có lượt import nào')).toBeInTheDocument()
		expect(
			screen.getAllByRole('link', { name: /Tải đề/ }).map((link) => link.getAttribute('href')),
		).toContain('/imports/new')
	})

	it('offers to reload when the list cannot be loaded', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/imports': [{ status: 500, body: { message: 'Server Error' } }, list()],
		})
		const { user } = renderApp('/imports')

		await user.click(await screen.findByRole('button', { name: 'Thử lại' }))

		await waitFor(() => {
			expect(screen.getByText('Chưa có lượt import nào')).toBeInTheDocument()
		})
	})
})
