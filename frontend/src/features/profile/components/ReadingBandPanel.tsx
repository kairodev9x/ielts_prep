import { useReadingBands } from '@/features/profile/api/queries'
import { ReadingBandChart } from '@/features/profile/components/ReadingBandChart'
import { describeError } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { EmptyState } from '@/shared/ui/EmptyState'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

export function ReadingBandPanel() {
  const bands = useReadingBands()

  if (bands.isPending) {
    return <Spinner size="lg" label="Đang tải lịch sử band…" className="mx-auto text-brand-600" />
  }
  if (bands.isError) {
    return (
      <ErrorState
        message={describeError(bands.error)}
        onRetry={() => {
          void bands.refetch()
        }}
      />
    )
  }
  if (bands.data.length === 0) {
    return (
      <EmptyState
        title="Chưa có bài thi thử nào"
        description="Band Reading chỉ tính ở chế độ Thi thử 60 phút."
        action={<ButtonLink to="/exams">Chọn đề để thi thử</ButtonLink>}
      />
    )
  }

  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5">
      <ReadingBandChart points={bands.data} />
    </section>
  )
}
