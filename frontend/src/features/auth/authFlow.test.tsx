import { screen, waitFor } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { EMAIL_TAKEN_MESSAGE } from '@/features/auth/components/RegisterForm'
import { INVALID_CREDENTIALS_MESSAGE } from '@/features/auth/components/LoginForm'
import { csrfCookieRoute, learnerFixture, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

const guest = { status: 401, body: { message: 'Unauthenticated.' } }
const loggedIn = { body: { data: learnerFixture } }

// SPEC US-01, end to end through the real route tree with a mocked API.
describe('authentication flow', () => {
  it('sends a guest to the login page and back to the requested page after login (AC3)', async () => {
    const { requests } = mockFetch({
      'GET /api/me': [guest, loggedIn],
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/login': { body: { two_factor: false } },
    })
    const { user, router } = renderApp('/?tab=review')

    await screen.findByRole('heading', { name: 'Đăng nhập' })
    expect(router.state.location.pathname).toBe('/login')
    expect(router.state.location.search).toBe('?redirect=%2F%3Ftab%3Dreview')

    await user.type(screen.getByLabelText(/Email/), 'do@example.com')
    await user.type(screen.getByLabelText(/Mật khẩu/), 'secret-pass')
    await user.click(screen.getByRole('button', { name: 'Đăng nhập' }))

    await waitFor(() => {
      expect(router.state.location.search).toBe('?tab=review')
    })
    expect(router.state.location.pathname).toBe('/')
    expect(requests.find((request) => request.path === '/api/login')?.body).toEqual({
      email: 'do@example.com',
      password: 'secret-pass',
    })
  })

  it('validates on the client before calling the API', async () => {
    const { requests } = mockFetch({ 'GET /api/me': guest })
    const { user } = renderApp('/login')

    await user.click(await screen.findByRole('button', { name: 'Đăng nhập' }))

    expect(await screen.findByText('Vui lòng nhập email.')).toBeInTheDocument()
    expect(screen.getByText('Vui lòng nhập mật khẩu.')).toBeInTheDocument()
    expect(screen.getByLabelText(/Email/)).toHaveFocus()
    expect(requests.map((request) => request.path)).toEqual(['/api/me'])
  })

  it('shows one message for wrong credentials without saying which field is wrong (AC2)', async () => {
    mockFetch({
      'GET /api/me': guest,
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/login': {
        status: 422,
        body: {
          message: 'These credentials do not match our records.',
          errors: { email: ['These credentials do not match our records.'] },
        },
      },
    })
    const { user } = renderApp('/login')

    await user.type(await screen.findByLabelText(/Email/), 'do@example.com')
    await user.type(screen.getByLabelText(/Mật khẩu/), 'wrong-pass')
    await user.click(screen.getByRole('button', { name: 'Đăng nhập' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(INVALID_CREDENTIALS_MESSAGE)
    expect(screen.getByLabelText(/Email/)).not.toHaveAttribute('aria-invalid')
  })

  it('tells the learner to wait when login is throttled', async () => {
    mockFetch({
      'GET /api/me': guest,
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/login': { status: 429, body: { message: 'Too Many Attempts.' } },
    })
    const { user } = renderApp('/login')

    await user.type(await screen.findByLabelText(/Email/), 'do@example.com')
    await user.type(screen.getByLabelText(/Mật khẩu/), 'whatever')
    await user.click(screen.getByRole('button', { name: 'Đăng nhập' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('thử lại sau ít phút')
  })

  it('registers and opens the home page (AC1)', async () => {
    const { requests } = mockFetch({
      'GET /api/me': [guest, loggedIn],
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/register': { status: 201 },
    })
    const { user, router } = renderApp('/register')

    await user.type(await screen.findByLabelText(/Họ tên/), 'Do Nguyen')
    await user.type(screen.getByLabelText(/Email/), 'do@example.com')
    await user.type(screen.getByLabelText(/^Mật khẩu/), 'secret-pass')
    await user.type(screen.getByLabelText(/Nhập lại mật khẩu/), 'secret-pass')
    await user.click(screen.getByRole('button', { name: 'Tạo tài khoản' }))

    expect(await screen.findByRole('heading', { name: 'Xin chào, Do Nguyen' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
    expect(requests.find((request) => request.path === '/api/register')?.body).toEqual({
      name: 'Do Nguyen',
      email: 'do@example.com',
      password: 'secret-pass',
      password_confirmation: 'secret-pass',
    })
  })

  it('shows a Vietnamese message when the email is already registered', async () => {
    mockFetch({
      'GET /api/me': guest,
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/register': {
        status: 422,
        body: {
          message: 'The email has already been taken.',
          errors: { email: ['The email has already been taken.'] },
        },
      },
    })
    const { user } = renderApp('/register')

    await user.type(await screen.findByLabelText(/Họ tên/), 'Do Nguyen')
    await user.type(screen.getByLabelText(/Email/), 'taken@example.com')
    await user.type(screen.getByLabelText(/^Mật khẩu/), 'secret-pass')
    await user.type(screen.getByLabelText(/Nhập lại mật khẩu/), 'secret-pass')
    await user.click(screen.getByRole('button', { name: 'Tạo tài khoản' }))

    expect(await screen.findByText(EMAIL_TAKEN_MESSAGE)).toBeInTheDocument()
    expect(screen.getByLabelText(/Email/)).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByLabelText(/Email/)).toHaveFocus()
  })

  it('tells the learner to wait when registration is throttled', async () => {
    mockFetch({
      'GET /api/me': guest,
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/register': { status: 429, body: { message: 'Too Many Attempts.' } },
    })
    const { user } = renderApp('/register')

    await user.type(await screen.findByLabelText(/Họ tên/), 'Do Nguyen')
    await user.type(screen.getByLabelText(/Email/), 'do@example.com')
    await user.type(screen.getByLabelText(/^Mật khẩu/), 'secret-pass')
    await user.type(screen.getByLabelText(/Nhập lại mật khẩu/), 'secret-pass')
    await user.click(screen.getByRole('button', { name: 'Tạo tài khoản' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('thử lại sau ít phút')
  })

  it('logs out, clears the session and returns to login (AC4)', async () => {
    mockFetch({
      'GET /api/me': loggedIn,
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/logout': { status: 204 },
    })
    const { user, router, queryClient } = renderApp('/')

    await user.click(await screen.findByRole('button', { name: 'Đăng xuất' }))

    await screen.findByRole('heading', { name: 'Đăng nhập' })
    expect(router.state.location.pathname).toBe('/login')
    expect(queryClient.getQueryData(['auth', 'current-learner'])).toBeNull()
  })

  it('sends a logged-in learner away from the login page', async () => {
    mockFetch({ 'GET /api/me': loggedIn })
    const { router } = renderApp('/login')

    expect(await screen.findByRole('heading', { name: 'Xin chào, Do Nguyen' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
  })

  // The guard is the only place that navigates after login, so it must honour ?redirect= too.
  it('sends a logged-in learner on the login page to the requested page', async () => {
    mockFetch({ 'GET /api/me': loggedIn })
    const { router } = renderApp('/login?redirect=%2F%3Ftab%3Dreview')

    expect(await screen.findByRole('heading', { name: 'Xin chào, Do Nguyen' })).toBeInTheDocument()
    expect(router.state.location.pathname).toBe('/')
    expect(router.state.location.search).toBe('?tab=review')
  })

  it('offers a retry when the session check fails for a reason other than being a guest', async () => {
    mockFetch({ 'GET /api/me': [{ status: 500, body: { message: 'Server Error' } }, loggedIn] })
    const { user } = renderApp('/')

    await user.click(await screen.findByRole('button', { name: 'Thử lại' }))

    expect(await screen.findByRole('heading', { name: 'Xin chào, Do Nguyen' })).toBeInTheDocument()
  })
})

describe('an expired session', () => {
  it('sends the learner to log in, then back to the page, when any request answers 401', async () => {
    const { requests } = mockFetch({
      'GET /api/me': loggedIn,
      'GET /api/imports': { status: 401, body: { message: 'Unauthenticated.' } },
    })
    const { router } = renderApp('/imports')

    await waitFor(() => {
      expect(router.state.location.pathname).toBe('/login')
    })
    expect(router.state.location.search).toBe('?redirect=%2Fimports')
    expect(requests.filter((request) => request.path === '/api/me')).toHaveLength(1)
  })
})
