import { isRouteErrorResponse, useRouteError } from 'react-router'
import { NotFoundPage } from '@/app/pages/NotFoundPage'
import { ErrorState } from '@/shared/ui/ErrorState'

/** Shown when a route throws while rendering; keeps the app from going blank. */
export function RouteErrorPage() {
  const error = useRouteError()

  if (isRouteErrorResponse(error) && error.status === 404) {
    return <NotFoundPage />
  }

  return (
    <main className="flex min-h-dvh items-center justify-center px-4">
      <ErrorState
        title="Đã có lỗi xảy ra"
        message="Trang gặp sự cố khi hiển thị. Vui lòng tải lại trang."
        onRetry={() => {
          window.location.reload()
        }}
      />
    </main>
  )
}
