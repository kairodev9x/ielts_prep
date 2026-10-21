import { Navigate, Outlet, useLocation } from 'react-router'
import { useCurrentLearner } from '@/features/auth/api/queries'
import { loginPathFor } from '@/features/auth/redirect'
import { describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { PageLoader } from '@/shared/ui/PageLoader'

/** Route guard: guests are sent to the login page and brought back afterwards (SPEC US-01 AC3). */
export function RequireAuth() {
  const location = useLocation()
  const { data: learner, isPending, isError, error, refetch } = useCurrentLearner()

  if (isPending) {
    return <PageLoader label="Đang kiểm tra phiên đăng nhập…" />
  }

  if (isError) {
    return (
      <ErrorState
        message={describeError(error)}
        onRetry={() => {
          void refetch()
        }}
      />
    )
  }

  if (learner === null) {
    return <Navigate to={loginPathFor(location.pathname + location.search)} replace />
  }

  return <Outlet />
}
