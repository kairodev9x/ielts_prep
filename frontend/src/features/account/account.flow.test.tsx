import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { WRONG_PASSWORD_MESSAGE } from '@/features/account/components/DeleteAccountForm'
import { EMAIL_IN_USE_MESSAGE } from '@/features/account/components/ProfileForm'
import { WRONG_CURRENT_PASSWORD_MESSAGE } from '@/features/account/components/PasswordForm'
import { csrfCookieRoute, learnerFixture, mockFetch } from '@/test/fetchMock'
import { renderApp } from '@/test/renderApp'

const loggedIn = { body: { data: learnerFixture } }

function section(name: string) {
	return screen.findByRole('region', { name })
}

// SPEC US-02, through the real route tree with a mocked API.
describe('account screen (S-03)', () => {
	it('opens from the learner name in the header (AC1)', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /api/exams': { body: { data: [] } },
			'GET /api/imports': { body: { data: [] } },
			'GET /api/attempts/in-progress': { body: { data: [] } },
			'GET /api/stats/mastery': {
				body: {
					data: {
						questionTypes: [],
						weaknesses: [],
						window: 20,
						minSampleSize: 8,
						weaknessBelow: 0.6,
					},
				},
			},
			'GET /api/recommendations': { body: { data: [] } },
		})
		const { user, router } = renderApp('/')

		await user.click(await screen.findByRole('link', { name: 'Tài khoản: Do Nguyen' }))

		expect(router.state.location.pathname).toBe('/account')
		expect(await screen.findByRole('heading', { name: 'Tài khoản', level: 1 })).toBeInTheDocument()
	})

	it('saves the name and email, then shows the new name in the header (AC2)', async () => {
		const { requests } = mockFetch({
			'GET /api/me': [
				loggedIn,
				{ body: { data: { ...learnerFixture, name: 'Do N.', email: 'new@example.com' } } },
			],
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'PUT /api/user/profile-information': { body: '' },
		})
		const { user } = renderApp('/account')
		const profile = await section('Thông tin')

		const name = within(profile).getByLabelText(/^Họ tên/)
		expect(name).toHaveValue('Do Nguyen')
		await user.clear(name)
		await user.type(name, '  Do N. ')
		const email = within(profile).getByLabelText(/^Email/)
		await user.clear(email)
		await user.type(email, 'new@example.com')
		await user.click(within(profile).getByRole('button', { name: 'Lưu thông tin' }))

		expect(await within(profile).findByText('Đã lưu thông tin.')).toBeInTheDocument()
		expect(screen.getByRole('link', { name: 'Tài khoản: Do N.' })).toBeInTheDocument()
		expect(
			requests.find((request) => request.path === '/api/user/profile-information')?.body,
		).toEqual({ name: 'Do N.', email: 'new@example.com' })
	})

	it('says when the email belongs to another account', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'PUT /api/user/profile-information': {
				status: 422,
				body: {
					message: 'The email has already been taken.',
					errors: { email: ['The email has already been taken.'] },
				},
			},
		})
		const { user } = renderApp('/account')
		const profile = await section('Thông tin')

		await user.click(within(profile).getByRole('button', { name: 'Lưu thông tin' }))

		expect(await within(profile).findByText(EMAIL_IN_USE_MESSAGE)).toBeInTheDocument()
		expect(within(profile).getByLabelText(/^Email/)).toHaveFocus()
		expect(within(profile).queryByText('Đã lưu thông tin.')).not.toBeInTheDocument()
	})

	it('changes the password and blanks the form (AC2)', async () => {
		const { requests } = mockFetch({
			'GET /api/me': loggedIn,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'PUT /api/user/password': { body: '' },
		})
		const { user } = renderApp('/account')
		const password = await section('Đổi mật khẩu')

		await user.type(within(password).getByLabelText(/^Mật khẩu hiện tại/), 'old-secret')
		await user.type(within(password).getByLabelText(/^Mật khẩu mới/), 'new-secret')
		await user.type(within(password).getByLabelText(/^Nhập lại mật khẩu mới/), 'new-secret')
		await user.click(within(password).getByRole('button', { name: 'Đổi mật khẩu' }))

		expect(await within(password).findByText('Đã đổi mật khẩu.')).toBeInTheDocument()
		expect(within(password).getByLabelText(/^Mật khẩu hiện tại/)).toHaveValue('')
		expect(within(password).getByLabelText(/^Mật khẩu mới/)).toHaveValue('')
		expect(requests.find((request) => request.path === '/api/user/password')?.body).toEqual({
			current_password: 'old-secret',
			password: 'new-secret',
			password_confirmation: 'new-secret',
		})
	})

	it('marks a wrong current password and keeps what was typed (AC3)', async () => {
		mockFetch({
			'GET /api/me': loggedIn,
			'GET /sanctum/csrf-cookie': csrfCookieRoute,
			'PUT /api/user/password': {
				status: 422,
				body: {
					message: 'The password is incorrect.',
					errors: { current_password: ['The password is incorrect.'] },
				},
			},
		})
		const { user } = renderApp('/account')
		const password = await section('Đổi mật khẩu')

		await user.type(within(password).getByLabelText(/^Mật khẩu hiện tại/), 'wrong-secret')
		await user.type(within(password).getByLabelText(/^Mật khẩu mới/), 'new-secret')
		await user.type(within(password).getByLabelText(/^Nhập lại mật khẩu mới/), 'new-secret')
		await user.click(within(password).getByRole('button', { name: 'Đổi mật khẩu' }))

		expect(await within(password).findByText(WRONG_CURRENT_PASSWORD_MESSAGE)).toBeInTheDocument()
		await waitFor(() => {
			expect(within(password).getByLabelText(/^Mật khẩu hiện tại/)).toHaveFocus()
		})
		expect(within(password).getByLabelText(/^Mật khẩu mới/)).toHaveValue('new-secret')
	})

	it('validates the new password before calling the API', async () => {
		const { requests } = mockFetch({ 'GET /api/me': loggedIn })
		const { user } = renderApp('/account')
		const password = await section('Đổi mật khẩu')

		await user.click(within(password).getByRole('button', { name: 'Đổi mật khẩu' }))

		expect(
			await within(password).findByText('Vui lòng nhập mật khẩu hiện tại.'),
		).toBeInTheDocument()
		expect(requests.map((request) => request.path)).toEqual(['/api/me'])
	})

	describe('account deletion (SPEC US-04)', () => {
		it('asks for the password, confirms what is lost, then logs out with a notice (AC1, AC3)', async () => {
			const { requests } = mockFetch({
				'GET /api/me': [loggedIn, { status: 401, body: { message: 'Unauthenticated.' } }],
				'GET /sanctum/csrf-cookie': csrfCookieRoute,
				'DELETE /api/user': { status: 204 },
			})
			const { user, router } = renderApp('/account')
			const area = await section('Xoá tài khoản')

			await user.type(within(area).getByLabelText(/^Mật khẩu hiện tại/), 'right-secret')
			await user.click(within(area).getByRole('button', { name: 'Xoá tài khoản' }))
			const dialog = screen.getByRole('dialog', { name: 'Xoá vĩnh viễn tài khoản?' })
			expect(within(dialog).getByText(/file PDF đã tải lên/)).toBeInTheDocument()
			expect(requests.some((request) => request.method === 'DELETE')).toBe(false)

			await user.click(within(dialog).getByRole('button', { name: 'Xoá vĩnh viễn' }))

			await waitFor(() => {
				expect(router.state.location.pathname).toBe('/login')
			})
			expect(
				await screen.findByText('Tài khoản và toàn bộ dữ liệu của bạn đã được xoá.'),
			).toBeInTheDocument()
			expect(requests.find((request) => request.method === 'DELETE')?.body).toEqual({
				password: 'right-secret',
			})
		})

		it('cancelling the confirmation deletes nothing', async () => {
			const { requests } = mockFetch({ 'GET /api/me': loggedIn })
			const { user } = renderApp('/account')
			const area = await section('Xoá tài khoản')

			await user.type(within(area).getByLabelText(/^Mật khẩu hiện tại/), 'right-secret')
			await user.click(within(area).getByRole('button', { name: 'Xoá tài khoản' }))
			await user.click(
				within(screen.getByRole('dialog', { name: 'Xoá vĩnh viễn tài khoản?' })).getByRole(
					'button',
					{ name: 'Huỷ' },
				),
			)

			expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
			expect(requests.map((request) => request.path)).toEqual(['/api/me'])
		})

		it('marks a wrong password and keeps the account (AC2)', async () => {
			mockFetch({
				'GET /api/me': loggedIn,
				'GET /sanctum/csrf-cookie': csrfCookieRoute,
				'DELETE /api/user': {
					status: 422,
					body: {
						message: 'The password is incorrect.',
						errors: { password: ['The password is incorrect.'] },
					},
				},
			})
			const { user, router } = renderApp('/account')
			const area = await section('Xoá tài khoản')

			await user.type(within(area).getByLabelText(/^Mật khẩu hiện tại/), 'wrong-secret')
			await user.click(within(area).getByRole('button', { name: 'Xoá tài khoản' }))
			await user.click(screen.getByRole('button', { name: 'Xoá vĩnh viễn' }))

			expect(await within(area).findByText(WRONG_PASSWORD_MESSAGE)).toBeInTheDocument()
			expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
			expect(router.state.location.pathname).toBe('/account')
		})

		it('needs the password before asking to confirm', async () => {
			mockFetch({ 'GET /api/me': loggedIn })
			const { user } = renderApp('/account')
			const area = await section('Xoá tài khoản')

			await user.click(within(area).getByRole('button', { name: 'Xoá tài khoản' }))

			expect(
				await within(area).findByText('Vui lòng nhập mật khẩu để xác nhận.'),
			).toBeInTheDocument()
			expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
		})
	})
})
