import { Navigate, Outlet, useSearchParams } from 'react-router'
import { useCurrentLearner } from '@/features/auth/api/queries'
import { REDIRECT_PARAM, safeRedirectPath } from '@/features/auth/redirect'
import { PageLoader } from '@/shared/ui/PageLoader'

/**
 * Route guard for login/register: a logged-in learner goes on to the page they asked for
 * (SPEC US-01 AC3). It is also how a successful login or registration leaves these pages:
 * the forms only refresh the session, so there is a single navigation and nothing to race.
 * If the session check fails, the guest pages still render so the learner can log in.
 */
export function RequireGuest() {
  const [searchParams] = useSearchParams()
  const { data: learner, isPending } = useCurrentLearner()

  if (isPending) {
    return <PageLoader />
  }

  if (learner !== undefined && learner !== null) {
    return <Navigate to={safeRedirectPath(searchParams.get(REDIRECT_PARAM))} replace />
  }

  return <Outlet />
}
