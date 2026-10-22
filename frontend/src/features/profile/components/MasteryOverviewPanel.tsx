import { useMastery } from '@/features/profile/api/queries'
import { MasteryTable } from '@/features/profile/components/MasteryTable'
import { WeaknessList } from '@/features/profile/components/WeaknessList'
import { describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

export function MasteryOverviewPanel() {
  const mastery = useMastery()

  if (mastery.isPending) {
    return <Spinner size="lg" label="Đang tải mức thành thạo…" className="mx-auto text-brand-600" />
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
