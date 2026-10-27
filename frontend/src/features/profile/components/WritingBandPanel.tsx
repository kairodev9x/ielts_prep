import { useWritingBands } from '@/features/writing/api/queries'
import { BandLineChart } from '@/shared/ui/BandLineChart'

/** SPEC US-50 AC4: Writing band over time; nothing until the first graded essay. */
export function WritingBandPanel() {
  const bands = useWritingBands()

  if (bands.data === undefined || bands.data.length === 0) return null

  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5">
      <BandLineChart
        title="Band Writing theo thời gian"
        description="Các bài đã chấm, cũ đến mới."
        label="Biểu đồ band Writing"
        points={bands.data.map((point) => ({
          id: point.submissionId,
          band: point.band,
          at: point.gradedAt,
        }))}
      />
    </section>
  )
}
