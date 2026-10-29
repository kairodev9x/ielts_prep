import { AuthCard } from '@/features/auth/components/AuthCard'
import { ForgotPasswordForm } from '@/features/auth/components/ForgotPasswordForm'
import { TextLink } from '@/shared/ui/TextLink'

/** S-04 Quên mật khẩu (SPEC US-03 AC1). */
export function ForgotPasswordPage() {
	return (
		<>
			<title>Quên mật khẩu · IELTS Prep</title>
			<AuthCard
				title="Quên mật khẩu"
				description="Nhập email đăng nhập, chúng tôi sẽ gửi link để đặt mật khẩu mới."
				footer={
					<>
						Nhớ ra mật khẩu? <TextLink to="/login">Đăng nhập</TextLink>
					</>
				}
			>
				<ForgotPasswordForm />
			</AuthCard>
		</>
	)
}
