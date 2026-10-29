import { useSearchParams } from 'react-router'
import { AuthCard } from '@/features/auth/components/AuthCard'
import { ExpiredLink, ResetPasswordForm } from '@/features/auth/components/ResetPasswordForm'
import { TextLink } from '@/shared/ui/TextLink'

/** S-05 Đặt lại mật khẩu, opened from the emailed link (SPEC US-03 AC2–AC3). */
export function ResetPasswordPage() {
	const [searchParams] = useSearchParams()
	const token = searchParams.get('token') ?? ''
	const email = searchParams.get('email') ?? ''

	return (
		<>
			<title>Đặt lại mật khẩu · IELTS Prep</title>
			<AuthCard
				title="Đặt lại mật khẩu"
				description="Chọn mật khẩu mới cho tài khoản của bạn."
				footer={<TextLink to="/login">Về trang đăng nhập</TextLink>}
			>
				{token === '' || email === '' ? (
					<ExpiredLink />
				) : (
					<ResetPasswordForm token={token} email={email} />
				)}
			</AuthCard>
		</>
	)
}
