import { cx } from '@/shared/lib/cx'

/** A grey placeholder in the shape of content still loading; decoration only. */
export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      aria-hidden="true"
      className={cx('animate-pulse rounded-md bg-slate-200 motion-reduce:animate-none', className)}
    />
  )
}

interface ListSkeletonProps {
  /** Announced to screen readers, e.g. "Đang tải danh sách import…". */
  label: string
  rows?: number
}

/** Loading state of a list of cards: the page keeps its shape while data arrives. */
export function ListSkeleton({ label, rows = 3 }: ListSkeletonProps) {
  return (
    <div
      role="status"
      className="flex flex-col divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white"
    >
      <span className="sr-only">{label}</span>
      {Array.from({ length: rows }, (_, index) => (
        <div key={index} className="flex flex-col gap-3 p-5 sm:p-6">
          <Skeleton className="h-4 w-1/3" />
          <Skeleton className="h-3 w-2/3" />
          <Skeleton className="h-3 w-1/2" />
        </div>
      ))}
    </div>
  )
}
