/**
 * Messages the login page shows after a flow that ends there, picked by `?notice=`.
 * Unknown values show nothing, so the URL cannot put arbitrary text on the page.
 */
export const NOTICE_PARAM = 'notice'

const LOGIN_NOTICES = {
	'password-reset': 'Đã đặt lại mật khẩu. Hãy đăng nhập bằng mật khẩu mới.',
	'account-deleted': 'Tài khoản và toàn bộ dữ liệu của bạn đã được xoá.',
} as const satisfies Record<string, string>

export type LoginNotice = keyof typeof LOGIN_NOTICES

export function loginNoticePath(notice: LoginNotice): string {
	return `/login?${NOTICE_PARAM}=${notice}`
}

export function loginNoticeMessage(value: string | null): string | undefined {
	return Object.entries(LOGIN_NOTICES).find(([notice]) => notice === value)?.[1]
}
