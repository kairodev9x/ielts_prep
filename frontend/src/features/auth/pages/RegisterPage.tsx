import { useSearchParams } from 'react-router'
import { AuthCard } from '@/features/auth/components/AuthCard'
import { RegisterForm } from '@/features/auth/components/RegisterForm'
import { REDIRECT_PARAM, safeRedirectPath } from '@/features/auth/redirect'
import { TextLink } from '@/shared/ui/TextLink'

export function RegisterPage() {
  const [searchParams] = useSearchParams()
  const redirectTo = safeRedirectPath(searchParams.get(REDIRECT_PARAM))

  return (
    <>
      <title>Đăng ký · IELTS Prep</title>
      <AuthCard
        title="Tạo tài khoản"
        description="Thư viện đề và lịch sử làm bài của bạn là riêng tư."
        footer={
          <>
            Đã có tài khoản?{' '}
            <TextLink to={{ pathname: '/login', search: searchParams.toString() }}>
              Đăng nhập
            </TextLink>
          </>
        }
      >
        <RegisterForm redirectTo={redirectTo} />
      </AuthCard>
    </>
  )
}
