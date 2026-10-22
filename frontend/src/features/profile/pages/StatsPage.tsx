import { MasteryOverviewPanel } from '@/features/profile/components/MasteryOverviewPanel'
import { ReadingBandPanel } from '@/features/profile/components/ReadingBandPanel'

/** S-50 Thống kê. Writing bands and criteria join with M5. */
export function StatsPage() {
  return (
    <div className="flex flex-col gap-8">
      <title>Thống kê · IELTS Prep</title>
      <header className="space-y-1">
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Thống kê</h1>
        <p className="text-sm text-slate-600">
          Bạn mạnh, yếu dạng câu nào và band thay đổi ra sao.
        </p>
      </header>
      <MasteryOverviewPanel />
      <ReadingBandPanel />
    </div>
  )
}
