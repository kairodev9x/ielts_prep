import { Navigate, Outlet } from 'react-router'
import { useCurrentLearner } from '@/features/auth/api/queries'
import { PageLoader } from '@/shared/ui/PageLoader'

/**
 * Route guard for login/register: a logged-in learner goes straight to the app.
 * If the session check fails, the guest pages still render so the learner can log in.
 */
export function RequireGuest() {
  const { data: learner, isPending } = useCurrentLearner()

  if (isPending) {
    return <PageLoader />
  }

  if (learner !== undefined && learner !== null) {
    return <Navigate to="/" replace />
  }

  return <Outlet />
}
