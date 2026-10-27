import { useReadingBands } from '@/features/profile/api/queries'
import { describeError } from '@/shared/api/errors'
import { BandLineChart } from '@/shared/ui/BandLineChart'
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
      <BandLineChart
        title="Band Reading theo thời gian"
        description="Các bài thi thử đã chấm, cũ đến mới."
        label="Biểu đồ band Reading"
        detailLabel="Câu đúng"
        points={bands.data.map((point) => ({
          id: point.attemptId,
          band: point.band,
          at: point.scoredAt,
          detail: `${String(point.rawScore)}/40 câu`,
        }))}
      />
    </section>
  )
}
