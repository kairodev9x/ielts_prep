import { screen, waitFor } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { readingDraftFixture, sectionFixture } from '@/test/examFixtures'
import {
	csrfCookieRoute,
	learnerFixture,
	mockFetch,
	type MockResponse,
	type RecordedRequest,
} from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type ExamVersion } from '@/types/api/exams'

const loggedIn = { body: { data: learnerFixture } }

/** What POST /api/exams answers: three empty passages (SPEC US-13 AC2). */
const blankDraft: ExamVersion = readingDraftFixture({
	id: 21,
	title: 'My own test',
	module: 'general_training',
	sections: [1, 2, 3].map((position) =>
		sectionFixture({ id: position, position, title: null, passage: null, groups: [] }),
	),
})

function setup(routes: Record<string, MockResponse> = {}, path = '/exams/new') {
	const mocks = mockFetch({
		'GET /api/me': loggedIn,
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		'GET /api/exams': { body: { data: [] } },
		'GET /api/exams?archived=1': { body: { data: [] } },
		'POST /api/exams': { status: 201, body: { data: blankDraft } },
		'GET /api/exam-versions/21': { body: { data: blankDraft } },
		...routes,
	})
	return { ...mocks, ...renderApp(path) }
}

function createRequests(requests: RecordedRequest[]) {
	return requests.filter((request) => request.method === 'POST' && request.path === '/api/exams')
}

// SPEC US-13 (S-13).
describe('writing an exam by hand', () => {
	it('is offered from the library, also when it is empty (AC1)', async () => {
		setup({}, '/exams')

		const links = await screen.findAllByRole('link', { name: 'Soạn đề mới' })
		expect(links.length).toBeGreaterThan(0)
		for (const link of links) expect(link).toHaveAttribute('href', '/exams/new')
	})

	it('creates the draft and opens it for editing (AC1, AC2)', async () => {
		const { requests, user, router } = setup()

		await user.type(await screen.findByLabelText(/^Tên đề/), '  My own test  ')
		await user.click(screen.getByRole('radio', { name: 'General Training' }))
		await user.click(screen.getByRole('button', { name: 'Tạo bản nháp' }))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/exam-versions/21/review')
		})
		expect(createRequests(requests).map((request) => (request as { body: unknown }).body)).toEqual([
			{ title: 'My own test', module: 'general_training' },
		])
		expect(await screen.findByRole('heading', { name: 'My own test' })).toBeInTheDocument()
	})

	it('starts as an Academic exam', async () => {
		setup()

		expect(await screen.findByRole('radio', { name: 'Academic' })).toBeChecked()
	})

	it('asks for a title before sending anything', async () => {
		const { requests, user } = setup()

		await user.click(await screen.findByRole('button', { name: 'Tạo bản nháp' }))

		const title = screen.getByLabelText(/^Tên đề/)
		expect(title).toHaveAccessibleDescription(/Vui lòng nhập tên đề\./)
		expect(title).toHaveAttribute('aria-invalid', 'true')
		expect(title).toHaveFocus()
		expect(createRequests(requests)).toHaveLength(0)
	})

	it("shows the server's message on the title", async () => {
		const { user } = setup({
			'POST /api/exams': {
				status: 422,
				body: {
					message: 'The title field must not be greater than 255 characters.',
					errors: { title: ['The title field must not be greater than 255 characters.'] },
				},
			},
		})

		await user.type(await screen.findByLabelText(/^Tên đề/), 'My own test')
		await user.click(screen.getByRole('button', { name: 'Tạo bản nháp' }))

		const title = screen.getByLabelText(/^Tên đề/)
		await waitFor(() => {
			expect(title).toHaveAccessibleDescription(/must not be greater than 255/)
		})
		expect(title).toHaveFocus()
	})

	it('says what went wrong otherwise', async () => {
		const { user } = setup({
			'POST /api/exams': {
				status: 500,
				body: { error: { code: 'server_error', message: 'Boom', details: {} } },
			},
		})

		await user.type(await screen.findByLabelText(/^Tên đề/), 'My own test')
		await user.click(screen.getByRole('button', { name: 'Tạo bản nháp' }))

		expect(await screen.findByRole('alert')).toBeInTheDocument()
	})
})
