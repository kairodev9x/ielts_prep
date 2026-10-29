import { describe, expect, it } from 'vitest'
import { loginNoticeMessage, loginNoticePath } from '@/features/auth/loginNotice'

describe('login notices', () => {
	it('puts a known notice in the login URL and reads its message back', () => {
		expect(loginNoticePath('password-reset')).toBe('/login?notice=password-reset')
		expect(loginNoticeMessage('password-reset')).toBe(
			'Đã đặt lại mật khẩu. Hãy đăng nhập bằng mật khẩu mới.',
		)
	})

	it('shows nothing for a missing or unknown notice', () => {
		expect(loginNoticeMessage(null)).toBeUndefined()
		expect(loginNoticeMessage('<b>hi</b>')).toBeUndefined()
		expect(loginNoticeMessage('toString')).toBeUndefined()
	})
})
