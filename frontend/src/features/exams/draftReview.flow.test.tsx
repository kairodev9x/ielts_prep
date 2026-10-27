import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { groupFixture, questionFixture, readingDraftFixture } from '@/test/examFixtures'
import { csrfCookieRoute, learnerFixture, mockFetch, type MockResponse } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'
import { type ExamVersion } from '@/types/api/exams'

const loggedIn = { body: { data: learnerFixture } }

function setup(version: ExamVersion, routes: Record<string, MockResponse | MockResponse[]> = {}) {
  const api = mockFetch({
    'GET /api/me': loggedIn,
    'GET /sanctum/csrf-cookie': csrfCookieRoute,
    [`GET /api/exam-versions/${String(version.id)}`]: { body: { data: version } },
    ...routes,
  })
  return { ...api, ...renderApp(`/exam-versions/${String(version.id)}/review`) }
}

/** The visible passage tab: hidden panels stay mounted, so queries are scoped to this one. */
function currentPanel(): HTMLElement {
  return screen.getByRole('tabpanel')
}

function question(number: number): HTMLElement {
  return screen.getByRole('form', { name: `Câu ${String(number)}` })
}

/** Passage 1 with a completion group whose question 1 has no answer yet. */
function draftWithCompletion(): ExamVersion {
  const version = readingDraftFixture()
  const [first, ...rest] = version.sections
  if (first === undefined) throw new Error('Fixture changed')
  const completion = groupFixture({
    id: 10,
    questionType: 'sentence_completion',
    instruction: 'Complete the sentences. Choose NO MORE THAN TWO WORDS from the passage.',
    wordLimit: { maxWords: 2, allowsNumber: false },
    questions: [
      questionFixture({
        id: 1,
        number: 1,
        prompt: 'Glass was first made from ____.',
        acceptedAnswers: [],
      }),
      ...(first.groups[0]?.questions.slice(1) ?? []),
    ],
  })
  return { ...version, sections: [{ ...first, groups: [completion] }, ...rest] }
}

// SPEC US-12 (S-12).
describe('draft review', () => {
  it('shows a passage beside its questions, one tab per passage (AC1)', async () => {
    const { user } = setup(readingDraftFixture())

    expect(
      await screen.findByRole('heading', { name: 'Cambridge 18 – Test 1' }),
    ).toBeInTheDocument()
    const tabs = screen.getAllByRole('tab')
    expect(tabs.map((tab) => tab.textContent)).toEqual(['Passage 1', 'Passage 2', 'Passage 3'])

    const panel = screen.getByRole('tabpanel', { name: 'Passage 1' })
    expect(within(panel).getByLabelText('Nội dung passage')).toHaveValue('Text of passage 1.')
    expect(within(panel).getByRole('heading', { name: /Câu 1–13/ })).toBeInTheDocument()

    await user.click(screen.getByRole('tab', { name: 'Passage 3' }))
    const third = screen.getByRole('tabpanel', { name: 'Passage 3' })
    expect(within(third).getByLabelText('Nội dung passage')).toHaveValue('Text of passage 3.')
    expect(within(third).getByRole('heading', { name: /Câu 27–40/ })).toBeInTheDocument()
  })

  it('saves the passage (AC2, AC4)', async () => {
    const version = readingDraftFixture()
    const saved = { ...version.sections[0], passage: 'Revised text.' }
    const { user, requests } = setup(version, {
      'PUT /api/sections/1': { body: { data: saved } },
    })

    await screen.findByRole('tabpanel')
    const passage = within(currentPanel()).getByLabelText('Nội dung passage')
    const form = within(currentPanel()).getByRole('form', { name: 'Passage' })
    expect(within(form).getByRole('button', { name: 'Lưu' })).toBeDisabled()

    await user.clear(passage)
    await user.type(passage, 'Revised text.')
    expect(within(form).getByText('Chưa lưu thay đổi')).toBeInTheDocument()
    await user.click(within(form).getByRole('button', { name: 'Lưu' }))

    expect(await within(form).findByText('Đã lưu')).toBeInTheDocument()
    expect(requests.find((request) => request.method === 'PUT')?.body).toEqual({
      title: 'Passage title 1',
      passage: 'Revised text.',
    })
  })

  it('ticks accepted answers from a closed list (AC2)', async () => {
    const version = readingDraftFixture()
    const { user, requests } = setup(version, {
      'PUT /api/questions/2': {
        body: {
          data: questionFixture({
            id: 2,
            number: 2,
            prompt: 'Statement 2.',
            acceptedAnswers: ['FALSE', 'NOT GIVEN'],
          }),
        },
      },
    })
    await screen.findByRole('tabpanel', { name: /^Passage 1/ })

    const form = question(2)
    expect(within(form).getByRole('checkbox', { name: 'FALSE' })).toBeChecked()
    await user.click(within(form).getByRole('checkbox', { name: 'NOT GIVEN' }))
    await user.click(within(form).getByRole('button', { name: 'Lưu' }))

    await waitFor(() => {
      expect(requests.find((request) => request.method === 'PUT')?.body).toEqual({
        prompt: 'Statement 2.',
        options: null,
        acceptedAnswers: ['FALSE', 'NOT GIVEN'],
      })
    })
  })

  it('flags a question without an answer and lets the learner add spellings (AC2, AC3)', async () => {
    const { user, requests } = setup(draftWithCompletion(), {
      'PUT /api/questions/1': {
        body: {
          data: questionFixture({
            id: 1,
            number: 1,
            prompt: 'Glass was first made from ____.',
            acceptedAnswers: ['sand', 'sea sand'],
          }),
        },
      },
    })
    await screen.findByRole('tabpanel', { name: /^Passage 1/ })

    const form = question(1)
    expect(within(form).getByText('Chưa có đáp án')).toBeInTheDocument()
    expect(within(form).getByText(/Tối đa 2 từ\./)).toBeInTheDocument()
    expect(screen.getByRole('tab', { name: 'Passage 1, 1 câu cần xem' })).toBeInTheDocument()

    await user.click(within(form).getByRole('button', { name: 'Thêm đáp án' }))
    await user.type(within(form).getByLabelText('Đáp án 1'), 'sand')
    await user.click(within(form).getByRole('button', { name: 'Thêm cách viết khác' }))
    await user.type(within(form).getByLabelText('Đáp án 2'), ' sea sand ')
    await user.click(within(form).getByRole('button', { name: 'Lưu' }))

    await waitFor(() => {
      expect(within(question(1)).queryByText('Chưa có đáp án')).not.toBeInTheDocument()
    })
    expect(requests.find((request) => request.method === 'PUT')?.body).toEqual({
      prompt: 'Glass was first made from ____.',
      options: null,
      acceptedAnswers: ['sand', 'sea sand'],
    })
  })

  it('filters to the questions that need review (AC3)', async () => {
    const { user } = setup(draftWithCompletion())
    await screen.findByRole('tabpanel', { name: /^Passage 1/ })
    expect(question(2)).toBeVisible()

    await user.click(screen.getByRole('checkbox', { name: 'Chỉ hiện câu cần xem (1)' }))

    expect(question(1)).toBeVisible()
    expect(screen.queryByRole('form', { name: 'Câu 2' })).not.toBeInTheDocument()
  })

  it('changes a group’s type and explains a word limit its answers no longer fit (AC2)', async () => {
    const { user, requests } = setup(readingDraftFixture(), {
      'PUT /api/question-groups/10': {
        status: 422,
        body: {
          error: {
            code: 'invalid_answer_key',
            message: 'The new word limit is shorter than the answers of questions 3, 5.',
            details: { questionNumbers: [3, 5] },
          },
        },
      },
    })
    const panel = await screen.findByRole('tabpanel', { name: /^Passage 1/ })
    const group = within(panel).getByRole('form', { name: 'Nhóm câu' })

    await user.selectOptions(within(group).getByLabelText('Dạng câu'), 'Sentence completion')
    await user.type(within(group).getByLabelText('Hướng dẫn'), ' ONE WORD ONLY.')
    await user.click(within(group).getByRole('button', { name: 'Lưu' }))

    expect(
      await within(group).findByText(
        'Giới hạn từ mới ngắn hơn đáp án của câu 3, 5. Sửa các đáp án đó trước.',
      ),
    ).toBeInTheDocument()
    expect(requests.find((request) => request.method === 'PUT')?.body).toMatchObject({
      questionType: 'sentence_completion',
      options: null,
    })
  })

  it('keeps unsaved input when switching passages', async () => {
    const { user } = setup(readingDraftFixture())
    await screen.findByRole('tabpanel')
    await user.type(within(currentPanel()).getByLabelText('Nội dung passage'), ' More.')

    await user.click(screen.getByRole('tab', { name: 'Passage 2' }))
    await user.click(screen.getByRole('tab', { name: 'Passage 1' }))

    expect(within(currentPanel()).getByLabelText('Nội dung passage')).toHaveValue(
      'Text of passage 1. More.',
    )
  })

  it('blocks publishing and lists every problem (AC5)', async () => {
    setup(draftWithCompletion())

    expect(await screen.findByText('Chưa publish được')).toBeInTheDocument()
    expect(screen.getByText('Câu chưa có đáp án: 1.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Publish' })).toBeDisabled()
  })

  it('publishes a complete draft, which becomes read-only (AC5, AC6)', async () => {
    const version = readingDraftFixture()
    const published = {
      ...version,
      state: 'published' as const,
      publishedAt: '2026-10-22T10:00:00+00:00',
    }
    const { user, requests } = setup(version, {
      'POST /api/exam-versions/12/publish': { body: { data: published } },
    })

    await user.click(await screen.findByRole('button', { name: 'Publish' }))

    expect(await screen.findByText(/Đã publish lúc/)).toBeInTheDocument()
    expect(within(currentPanel()).getByLabelText('Nội dung passage')).toBeDisabled()
    expect(screen.queryByRole('button', { name: 'Lưu' })).not.toBeInTheDocument()
    expect(requests.some((request) => request.path === '/api/exam-versions/12/publish')).toBe(true)
  })

  it('shows the server’s list when it refuses to publish (AC5)', async () => {
    const { user } = setup(readingDraftFixture(), {
      'POST /api/exam-versions/12/publish': {
        status: 422,
        body: {
          error: {
            code: 'exam_version_not_publishable',
            message: 'x',
            details: { questionCount: 39, requiredQuestionCount: 40, questionsWithoutAnswer: [] },
          },
        },
      },
    })

    await user.click(await screen.findByRole('button', { name: 'Publish' }))

    expect(await screen.findByText('Đề có 39 câu, cần đúng 40 câu.')).toBeInTheDocument()
  })

  it('opens a new draft from a published version (AC6)', async () => {
    const published = readingDraftFixture({
      state: 'published',
      publishedAt: '2026-10-22T10:00:00+00:00',
    })
    const draft = readingDraftFixture({ id: 13, number: 2 })
    const { user, router } = setup(published, {
      'POST /api/exam-versions/12/new-version': { status: 201, body: { data: draft } },
    })

    await user.click(await screen.findByRole('button', { name: 'Tạo phiên bản mới' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/exam-versions/13/review')
    })
    expect(await screen.findByText(/Bản nháp · phiên bản 2/)).toBeInTheDocument()
    expect(within(currentPanel()).getByLabelText('Nội dung passage')).toBeEnabled()
  })

  it('says when the exam does not exist or is not the learner’s', async () => {
    mockFetch({
      'GET /api/me': loggedIn,
      'GET /api/exam-versions/99': {
        status: 404,
        body: { error: { code: 'not_found', message: 'Not found.', details: {} } },
      },
    })
    renderApp('/exam-versions/99/review')

    expect(await screen.findByRole('heading', { name: 'Không tìm thấy đề' })).toBeInTheDocument()
  })
})
