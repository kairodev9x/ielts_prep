import { useNavigate } from 'react-router'
import { useLogout } from '@/features/auth/api/queries'
import { describeError } from '@/shared/api/errors'
import { Button } from '@/shared/ui/Button'

export function LogoutButton() {
  const navigate = useNavigate()
  const logoutMutation = useLogout()

  return (
    <div className="flex items-center gap-2">
      {logoutMutation.isError && (
        <p role="alert" className="text-sm text-danger-700">
          {describeError(logoutMutation.error)}
        </p>
      )}
      <Button
        variant="ghost"
        size="sm"
        isLoading={logoutMutation.isPending}
        onClick={() => {
          logoutMutation.mutate(undefined, {
            onSuccess: () => {
              void navigate('/login', { replace: true })
            },
          })
        }}
      >
        Đăng xuất
      </Button>
    </div>
  )
}
