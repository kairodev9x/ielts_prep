import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import {
	groupFixture,
	questionFixture,
	readingDraftFixture,
	sectionFixture,
} from '@/test/examFixtures'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type ExamVersion, type Section } from '@/types/api/exams'

const loggedIn = { body: { data: learnerFixture } }

/**
 * A draft whose passages hold these many questions, one TFNG group each (ids 10, 20, 30),
 * numbered across the test with ids equal to their numbers.
 */
function draft(counts: number[]): ExamVersion {
	let number = 0
	const sections: Section[] = counts.map((count, index) => {
		const questions = Array.from({ length: count }, () => {
			number++
			return questionFixture({ id: number, number, acceptedAnswers: [] })
		})
		return sectionFixture({
			id: index + 1,
			position: index + 1,
			groups: count === 0 ? [] : [groupFixture({ id: (index + 1) * 10, questions })],
		})
	})
	return readingDraftFixture({ sections })
}

function setup(version: ExamVersion, routes: Record<string, MockResponse> = {}) {
	const api = mockFetch({
		'GET /api/me': loggedIn,
		'GET /sanctum/csrf-cookie': csrfCookieRoute,
		[`GET /api/exam-versions/${String(version.id)}`]: { body: { data: version } },
		...routes,
	})
	return { ...api, ...renderApp(`/exam-versions/${String(version.id)}/review`) }
}

function sent(
	requests: { method: string; path: string; body: unknown }[],
	method: string,
	path: string,
) {
	return requests.filter((request) => request.method === method && request.path === path)
}

async function openNewGroupForm(user: ReturnType<typeof setup>['user'], passage: number) {
	await user.click(
		await screen.findByRole('tab', { name: new RegExp(`^Passage ${String(passage)}`) }),
	)
	await user.click(
		await screen.findByRole('button', { name: `Thêm nhóm câu vào Passage ${String(passage)}` }),
	)
	return screen.getByRole('form', { name: `Nhóm câu mới cho Passage ${String(passage)}` })
}

// SPEC US-12 AC7–AC8 (S-12), US-13.
describe('draft structure', () => {
	it('adds a group of blank questions to a passage', async () => {
		const blank = draft([0, 0, 0])
		const withGroup = draft([3, 0, 0])
		const { requests, user } = setup(blank, {
			'POST /api/sections/1/question-groups': { status: 201, body: { data: withGroup } },
		})

		const form = await openNewGroupForm(user, 1)
		await user.selectOptions(within(form).getByLabelText('Dạng câu'), 'sentence_completion')
		await user.type(within(form).getByLabelText(/^Hướng dẫn/), '  Write NO MORE THAN TWO WORDS.  ')
		await user.type(within(form).getByLabelText(/^Số câu/), '3')
		await user.click(within(form).getByRole('button', { name: 'Thêm nhóm' }))

		expect(await screen.findByRole('form', { name: 'Câu 3' })).toBeInTheDocument()
		expect(sent(requests, 'POST', '/api/sections/1/question-groups').map((r) => r.body)).toEqual([
			{
				questionType: 'sentence_completion',
				instruction: 'Write NO MORE THAN TWO WORDS.',
				questionCount: 3,
			},
		])
		expect(screen.queryByRole('form', { name: /Nhóm câu mới/ })).not.toBeInTheDocument()
		expect(screen.getByRole('button', { name: 'Thêm nhóm câu vào Passage 1' })).toHaveFocus()
	})

	it('checks the new group before sending it', async () => {
		const { requests, user } = setup(draft([20, 18, 0]))

		const form = await openNewGroupForm(user, 3)
		await user.click(within(form).getByRole('button', { name: 'Thêm nhóm' }))

		const instruction = within(form).getByLabelText(/^Hướng dẫn/)
		expect(instruction).toHaveAccessibleDescription(/Vui lòng nhập hướng dẫn/)
		expect(instruction).toHaveFocus()

		await user.type(instruction, 'Write TRUE, FALSE or NOT GIVEN.')
		await user.type(within(form).getByLabelText(/^Số câu/), '3')
		await user.click(within(form).getByRole('button', { name: 'Thêm nhóm' }))

		expect(within(form).getByLabelText(/^Số câu/)).toHaveAccessibleDescription(
			/Đề chỉ còn thêm được 2 câu/,
		)
		expect(sent(requests, 'POST', '/api/sections/3/question-groups')).toHaveLength(0)
	})

	it("explains the server's refusal of a 41st question", async () => {
		const { user } = setup(draft([20, 18, 0]), {
			'POST /api/sections/3/question-groups': {
				status: 422,
				body: {
					error: {
						code: 'too_many_questions',
						message: 'Cannot add 2 question(s): the draft has 39 of at most 40.',
						details: { questionCount: 39, adding: 2, maximum: 40 },
					},
				},
			},
		})

		const form = await openNewGroupForm(user, 3)
		await user.type(within(form).getByLabelText(/^Hướng dẫn/), 'Write TRUE, FALSE or NOT GIVEN.')
		await user.type(within(form).getByLabelText(/^Số câu/), '2')
		await user.click(within(form).getByRole('button', { name: 'Thêm nhóm' }))

		expect(await within(form).findByRole('alert')).toHaveTextContent(
			'Đề đã có 39 câu, tối đa 40 câu. Xoá bớt câu trước khi thêm.',
		)
	})

	it('adds a blank question at the end of a group', async () => {
		const { requests, user } = setup(draft([2, 0, 0]), {
			'POST /api/question-groups/10/questions': { status: 201, body: { data: draft([3, 0, 0]) } },
		})

		await user.click(
			await screen.findByRole('button', {
				name: 'Thêm câu vào nhóm Câu 1–2 · TRUE / FALSE / NOT GIVEN',
			}),
		)

		expect(await screen.findByRole('form', { name: 'Câu 3' })).toBeInTheDocument()
		expect(sent(requests, 'POST', '/api/question-groups/10/questions')).toHaveLength(1)
	})

	it('removes a question only once confirmed', async () => {
		const { requests, user } = setup(draft([3, 0, 0]), {
			'DELETE /api/questions/2': { body: { data: draft([2, 0, 0]) } },
		})

		await user.click(await screen.findByRole('button', { name: 'Xoá câu 2' }))
		await user.click(
			within(screen.getByRole('dialog', { name: 'Xoá câu 2?' })).getByRole('button', {
				name: 'Huỷ',
			}),
		)
		expect(sent(requests, 'DELETE', '/api/questions/2')).toHaveLength(0)

		await user.click(screen.getByRole('button', { name: 'Xoá câu 2' }))
		await user.click(
			within(screen.getByRole('dialog', { name: 'Xoá câu 2?' })).getByRole('button', {
				name: 'Xoá',
			}),
		)

		await waitFor(() => {
			expect(screen.queryByRole('form', { name: 'Câu 3' })).not.toBeInTheDocument()
		})
		expect(sent(requests, 'DELETE', '/api/questions/2')).toHaveLength(1)
	})

	it('removes a group with its questions once confirmed', async () => {
		const { requests, user } = setup(draft([3, 0, 0]), {
			'DELETE /api/question-groups/10': { body: { data: draft([0, 0, 0]) } },
		})

		await user.click(
			await screen.findByRole('button', {
				name: 'Xoá nhóm Câu 1–3 · TRUE / FALSE / NOT GIVEN',
			}),
		)
		const dialog = screen.getByRole('dialog', { name: 'Xoá nhóm câu này?' })
		expect(dialog).toHaveTextContent('nhóm và 3 câu của nó sẽ bị xoá')
		await user.click(within(dialog).getByRole('button', { name: 'Xoá' }))

		expect(
			await within(screen.getByRole('tabpanel')).findByText(
				'Passage này chưa có nhóm câu hỏi nào.',
			),
		).toBeInTheDocument()
		expect(sent(requests, 'DELETE', '/api/question-groups/10')).toHaveLength(1)
	})

	it('says why a removal failed', async () => {
		const { user } = setup(draft([3, 0, 0]), {
			'DELETE /api/questions/2': {
				status: 409,
				body: {
					error: {
						code: 'exam_version_already_published',
						message: 'Exam version [12] is already published.',
						details: {},
					},
				},
			},
		})

		await user.click(await screen.findByRole('button', { name: 'Xoá câu 2' }))
		await user.click(
			within(screen.getByRole('dialog', { name: 'Xoá câu 2?' })).getByRole('button', {
				name: 'Xoá',
			}),
		)

		expect(
			await within(screen.getByRole('form', { name: 'Câu 2' })).findByRole('alert'),
		).toHaveTextContent('Đề đã publish nên không sửa được nữa.')
		expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
	})

	it('stops adding once the draft holds 40 questions', async () => {
		setup(draft([13, 13, 14]))

		expect(
			await screen.findByRole('button', { name: 'Thêm nhóm câu vào Passage 1' }),
		).toBeDisabled()
		expect(
			screen.getByRole('button', { name: 'Thêm câu vào nhóm Câu 1–13 · TRUE / FALSE / NOT GIVEN' }),
		).toBeDisabled()
	})

	it('lists passages and groups without questions among the publish problems (AC8)', async () => {
		setup(draft([0, 0, 0]))

		expect(
			await screen.findByText('Passage chưa có câu hỏi nào: Passage 1, Passage 2, Passage 3.'),
		).toBeInTheDocument()
		expect(screen.getByRole('button', { name: 'Publish' })).toBeDisabled()
	})

	it('offers no structure changes on a published version', async () => {
		setup(readingDraftFixture({ state: 'published', publishedAt: '2026-10-22T09:30:00+00:00' }))

		expect(await screen.findByRole('button', { name: 'Tạo phiên bản mới' })).toBeInTheDocument()
		expect(screen.queryByRole('button', { name: /^Thêm nhóm câu/ })).not.toBeInTheDocument()
		expect(screen.queryByRole('button', { name: /^Thêm câu/ })).not.toBeInTheDocument()
		expect(screen.queryByRole('button', { name: /^Xoá/ })).not.toBeInTheDocument()
	})
})
