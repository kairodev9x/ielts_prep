import { useSearchParams } from 'react-router'
import { AuthCard } from '@/features/auth/components/AuthCard'
import { LoginForm } from '@/features/auth/components/LoginForm'
import { loginNoticeMessage, NOTICE_PARAM } from '@/features/auth/loginNotice'
import { Alert } from '@/shared/ui/Alert'
import { TextLink } from '@/shared/ui/TextLink'

export function LoginPage() {
	const [searchParams] = useSearchParams()
	const notice = loginNoticeMessage(searchParams.get(NOTICE_PARAM))

	return (
		<>
			<title>Đăng nhập · IELTS Prep</title>
			<AuthCard
				title="Đăng nhập"
				description="Tiếp tục ôn luyện với thư viện đề của bạn."
				footer={
					<>
						Chưa có tài khoản?{' '}
						<TextLink to={{ pathname: '/register', search: searchParams.toString() }}>
							Đăng ký
						</TextLink>
					</>
				}
			>
				{notice !== undefined && (
					<Alert variant="success" className="mb-5">
						{notice}
					</Alert>
				)}
				<LoginForm />
			</AuthCard>
		</>
	)
}
