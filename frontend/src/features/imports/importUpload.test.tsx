import { fireEvent, screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import type * as PdfPreviewModule from '@/features/imports/pdf/pdfPreview'
import { type PdfPreview } from '@/features/imports/pdf/pdfPreview'
import { importJobFixture } from '@/test/importFixtures'
import { csrfCookieRoute, learnerFixture, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

// pdf.js needs a real canvas and worker; the screens only need the page count.
const pdf = vi.hoisted(() => ({ pageCount: 30, unreadable: false }))

vi.mock('@/features/imports/pdf/pdfPreview', async (importOriginal) => {
  const original = await importOriginal<typeof PdfPreviewModule>()
  return {
    ...original,
    openPdfPreview: (): Promise<PdfPreview> =>
      pdf.unreadable
        ? Promise.reject(new original.UnreadablePdfError())
        : Promise.resolve({
            pageCount: pdf.pageCount,
            renderPage: () => ({ done: Promise.resolve(), cancel: () => undefined }),
            destroy: () => undefined,
          }),
  }
})

const loggedIn = { body: { data: learnerFixture } }

function pdfFile(name = 'cambridge_18-test_1.pdf', size = 2 * 1024 * 1024): File {
  const file = new File(['%PDF-1.7'], name, { type: 'application/pdf' })
  Object.defineProperty(file, 'size', { value: size })
  return file
}

async function choose(file: File) {
  fireEvent.change(await screen.findByLabelText(/File PDF/), { target: { files: [file] } })
}

function setup(routes: Parameters<typeof mockFetch>[0] = {}, { pageCount = 30 } = {}) {
  pdf.pageCount = pageCount
  pdf.unreadable = false
  const api = mockFetch({ 'GET /api/me': loggedIn, ...routes })
  return { ...api, ...renderApp('/imports/new') }
}

// SPEC US-10 (S-10).
describe('import upload', () => {
  it('refuses a file that is not a PDF before uploading anything (AC1)', async () => {
    const { requests } = setup()

    await choose(new File(['x'], 'notes.docx', { type: 'application/msword' }))

    expect(await screen.findByText('Chỉ nhận file PDF.')).toBeInTheDocument()
    expect(screen.getByLabelText(/File PDF/)).toHaveAttribute('aria-invalid', 'true')
    expect(screen.queryByRole('list', { name: 'Các trang của file PDF' })).not.toBeInTheDocument()
    expect(requests.map((request) => request.path)).toEqual(['/api/me'])
  })

  it('refuses a PDF over 50 MB (AC1)', async () => {
    setup()

    await choose(pdfFile('big.pdf', 50 * 1024 * 1024 + 1))

    expect(await screen.findByText('File lớn hơn 50 MB.')).toBeInTheDocument()
  })

  it('says so when the PDF cannot be opened', async () => {
    setup()
    pdf.unreadable = true

    await choose(pdfFile())

    expect(
      await screen.findByText('Không đọc được file PDF này (file hỏng hoặc có mật khẩu).'),
    ).toBeInTheDocument()
  })

  it('picks pages on the thumbnails, uploads and moves to the import list (AC2, AC4, AC5)', async () => {
    const created = importJobFixture({ id: 9, status: 'uploaded', examVersionId: null })
    const { requests, user, router } = setup({
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/imports': { status: 201, body: { data: created } },
      'GET /api/imports': { body: { data: [created] } },
    })

    await choose(pdfFile())

    const pages = await screen.findByRole('list', { name: 'Các trang của file PDF' })
    expect(within(pages).getAllByRole('button')).toHaveLength(30)
    expect(screen.getByLabelText(/Tên đề/)).toHaveValue('cambridge 18 test 1')
    expect(screen.getByRole('radio', { name: 'Academic' })).toBeChecked()

    await user.click(within(pages).getByRole('button', { name: 'Trang 5' }))
    await user.click(within(pages).getByRole('button', { name: 'Trang 2' }))
    await user.click(screen.getByRole('radio', { name: 'Trang đáp án' }))
    await user.click(within(pages).getByRole('button', { name: 'Trang 29' }))
    await user.click(within(pages).getByRole('button', { name: 'Trang 30' }))

    expect(within(pages).getByRole('button', { name: 'Trang 3, trang đề' })).toHaveAttribute(
      'aria-pressed',
      'true',
    )
    expect(
      within(pages).getByRole('button', { name: 'Trang 30, trang đáp án' }),
    ).toBeInTheDocument()
    expect(screen.getByText('Đã chọn 6/40 trang.')).toBeInTheDocument()

    await user.clear(screen.getByLabelText(/Tên đề/))
    await user.type(screen.getByLabelText(/Tên đề/), 'Cambridge 18 – Test 1')
    await user.click(screen.getByRole('radio', { name: 'General Training' }))
    await user.click(screen.getByRole('button', { name: 'Tải lên và dựng đề' }))

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/imports')
    })
    expect(await screen.findByText('Đã tải lên')).toBeInTheDocument()

    const body = requests.find((request) => request.method === 'POST')?.body
    expect(body).toBeInstanceOf(FormData)
    const form = body as FormData
    expect(form.get('file')).toBeInstanceOf(File)
    expect(Object.fromEntries([...form.entries()].filter(([key]) => key !== 'file'))).toEqual({
      title: 'Cambridge 18 – Test 1',
      module: 'general_training',
      'questionPages[from]': '2',
      'questionPages[to]': '5',
      'answerPages[from]': '29',
      'answerPages[to]': '30',
    })
  })

  it('leaves the answer pages out when none are picked', async () => {
    const created = importJobFixture({ status: 'uploaded', answerPages: null })
    const { requests, user } = setup({
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/imports': { status: 201, body: { data: created } },
      'GET /api/imports': { body: { data: [created] } },
    })
    await choose(pdfFile())

    const questionPages = await screen.findByRole('group', { name: 'Trang đề' })
    await user.type(within(questionPages).getByLabelText(/Từ trang/), '1')
    await user.type(within(questionPages).getByLabelText(/Đến trang/), '14')
    await user.click(screen.getByRole('button', { name: 'Tải lên và dựng đề' }))

    await waitFor(() => {
      expect(requests.some((request) => request.method === 'POST')).toBe(true)
    })
    const form = requests.find((request) => request.method === 'POST')?.body as FormData
    expect(form.has('answerPages[from]')).toBe(false)
  })

  it('blocks more than 40 pages and shows the limit (AC3)', async () => {
    const { user } = setup({}, { pageCount: 120 })
    await choose(pdfFile())

    const pages = await screen.findByRole('list', { name: 'Các trang của file PDF' })
    await user.click(within(pages).getByRole('button', { name: 'Trang 1' }))
    await user.click(within(pages).getByRole('button', { name: 'Trang 41' }))

    expect(
      screen.getByText(/Đã chọn 41\/40 trang\. Mỗi lần import tối đa 40 trang/),
    ).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Tải lên và dựng đề' })).toBeDisabled()
  })

  it('requires the question pages and focuses the first missing field', async () => {
    const { requests, user } = setup()
    await choose(pdfFile())

    await user.click(await screen.findByRole('button', { name: 'Tải lên và dựng đề' }))

    expect(await screen.findByText('Nhập trang bắt đầu của trang đề.')).toBeInTheDocument()
    const questionPages = screen.getByRole('group', { name: 'Trang đề' })
    expect(within(questionPages).getByLabelText(/Từ trang/)).toHaveFocus()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('explains a page range the server refuses', async () => {
    const { user } = setup({
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/imports': {
        status: 422,
        body: {
          error: {
            code: 'invalid_import',
            message: 'Pages 1–14 are outside the document, which has 12 pages.',
            details: { pageCount: 12 },
          },
        },
      },
    })
    await choose(pdfFile())
    const pages = await screen.findByRole('list', { name: 'Các trang của file PDF' })
    await user.click(within(pages).getByRole('button', { name: 'Trang 1' }))
    await user.click(within(pages).getByRole('button', { name: 'Trang 14' }))

    await user.click(screen.getByRole('button', { name: 'Tải lên và dựng đề' }))

    expect(
      await screen.findByText('Khoảng trang nằm ngoài file: file chỉ có 12 trang.'),
    ).toBeInTheDocument()
  })
})
