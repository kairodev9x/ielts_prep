import { useSearchParams } from 'react-router'
import { AuthCard } from '@/features/auth/components/AuthCard'
import { LoginForm } from '@/features/auth/components/LoginForm'
import { REDIRECT_PARAM, safeRedirectPath } from '@/features/auth/redirect'
import { TextLink } from '@/shared/ui/TextLink'

export function LoginPage() {
  const [searchParams] = useSearchParams()
  const redirectTo = safeRedirectPath(searchParams.get(REDIRECT_PARAM))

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
        <LoginForm redirectTo={redirectTo} />
      </AuthCard>
    </>
  )
}
