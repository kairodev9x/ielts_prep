import { Spinner } from '@/shared/ui/Spinner'

/** Full-area loading state, e.g. while the session is being checked. */
export function PageLoader({ label = 'Đang tải…' }: { label?: string }) {
  return (
    <div className="flex min-h-dvh items-center justify-center text-brand-600">
      <Spinner size="lg" label={label} />
    </div>
  )
}
