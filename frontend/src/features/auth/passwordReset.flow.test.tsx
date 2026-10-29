import { screen, waitFor } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { RESET_LINK_SENT_MESSAGE } from '@/features/auth/components/ForgotPasswordForm'
import { csrfCookieRoute, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

const guest = { status: 401, body: { message: 'Unauthenticated.' } }
const invalidToken = {
	status: 422,
	body: {
		message: 'This password reset token is invalid.',
		errors: { email: ['This password reset token is invalid.'] },
	},
}

// SPEC US-03, through the real route tree with a mocked API.
describe('password reset', () => {
	it('links from the login page and confirms the same way for any email (AC1)', async () => {
		const { requests } = mockFetch({
			'GET /api/me': guest,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'POST /api/forgot-password': { body: { message: 'If this email has an account…' } },
		})
		const { user, router } = renderApp('/login')

		await user.click(await screen.findByRole('link', { name: 'Quên mật khẩu?' }))
		expect(router.state.location.pathname).toBe('/forgot-password')

		await user.type(await screen.findByLabelText(/^Email/), ' do@example.com ')
		await user.click(screen.getByRole('button', { name: 'Gửi link đặt lại' }))

		expect(await screen.findByText(RESET_LINK_SENT_MESSAGE)).toBeInTheDocument()
		expect(screen.queryByLabelText(/^Email/)).not.toBeInTheDocument()
		expect(requests.find((request) => request.path === '/api/forgot-password')?.body).toEqual({
			email: 'do@example.com',
		})
	})

	it('validates the email before calling the API', async () => {
		const { requests } = mockFetch({ 'GET /api/me': guest })
		const { user } = renderApp('/forgot-password')

		await user.click(await screen.findByRole('button', { name: 'Gửi link đặt lại' }))

		expect(await screen.findByText('Vui lòng nhập email.')).toBeInTheDocument()
		expect(screen.getByLabelText(/^Email/)).toHaveFocus()
		expect(requests.map((request) => request.path)).toEqual(['/api/me'])
	})

	it('sets a new password from the link, then asks to log in with it (AC2)', async () => {
		const { requests } = mockFetch({
			'GET /api/me': guest,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'POST /api/reset-password': { body: { message: 'Your password has been reset.' } },
		})
		const { user, router } = renderApp('/reset-password?token=abc123&email=do%40example.com')

		expect(await screen.findByText('do@example.com')).toBeInTheDocument()
		await user.type(screen.getByLabelText(/^Mật khẩu mới/), 'new-secret')
		await user.type(screen.getByLabelText(/^Nhập lại mật khẩu mới/), 'new-secret')
		await user.click(screen.getByRole('button', { name: 'Đặt lại mật khẩu' }))

		await waitFor(() => {
			expect(router.state.location.pathname).toBe('/login')
		})
		expect(
			await screen.findByText('Đã đặt lại mật khẩu. Hãy đăng nhập bằng mật khẩu mới.'),
		).toBeInTheDocument()
		expect(requests.find((request) => request.path === '/api/reset-password')?.body).toEqual({
			token: 'abc123',
			email: 'do@example.com',
			password: 'new-secret',
			password_confirmation: 'new-secret',
		})
	})

	it('offers a new link when the token is wrong, used or expired (AC3)', async () => {
		mockFetch({
			'GET /api/me': guest,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'POST /api/reset-password': invalidToken,
		})
		const { user } = renderApp('/reset-password?token=old&email=do%40example.com')

		await user.type(await screen.findByLabelText(/^Mật khẩu mới/), 'new-secret')
		await user.type(screen.getByLabelText(/^Nhập lại mật khẩu mới/), 'new-secret')
		await user.click(screen.getByRole('button', { name: 'Đặt lại mật khẩu' }))

		expect(await screen.findByText('Link không còn hiệu lực')).toBeInTheDocument()
		expect(screen.getByRole('link', { name: 'Gửi link mới' })).toHaveAttribute(
			'href',
			'/forgot-password',
		)
	})

	it('treats a link without token or email as invalid (AC3)', async () => {
		mockFetch({ 'GET /api/me': guest })
		renderApp('/reset-password?token=abc123')

		expect(await screen.findByText('Link không còn hiệu lực')).toBeInTheDocument()
		expect(screen.queryByLabelText(/^Mật khẩu mới/)).not.toBeInTheDocument()
	})

	it('ignores a notice the app does not know', async () => {
		mockFetch({ 'GET /api/me': guest })
		renderApp('/login?notice=hello')

		await screen.findByRole('heading', { name: 'Đăng nhập' })
		expect(screen.queryByRole('status')).not.toBeInTheDocument()
	})
})
