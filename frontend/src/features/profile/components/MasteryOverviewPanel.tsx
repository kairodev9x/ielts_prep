import { useMastery } from '@/features/profile/api/queries'
import { MasteryTable } from '@/features/profile/components/MasteryTable'
import { WeaknessList } from '@/features/profile/components/WeaknessList'
import { describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { ListSkeleton } from '@/shared/ui/Skeleton'

export function MasteryOverviewPanel() {
  const mastery = useMastery()

  if (mastery.isPending) {
    return <ListSkeleton label="Đang tải mức thành thạo…" rows={2} />
  }
  if (mastery.isError) {
    return (
      <ErrorState
        message={describeError(mastery.error)}
        onRetry={() => {
          void mastery.refetch()
        }}
      />
    )
  }

  return (
    <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
      <section className="rounded-2xl border border-slate-200 bg-white p-5">
        <MasteryTable overview={mastery.data} />
      </section>
      <WeaknessList overview={mastery.data} />
    </div>
  )
}
