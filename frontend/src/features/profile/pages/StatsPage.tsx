import { MasteryOverviewPanel } from '@/features/profile/components/MasteryOverviewPanel'
import { PracticeRecommendationsPanel } from '@/features/profile/components/PracticeRecommendationsPanel'
import { ReadingBandPanel } from '@/features/profile/components/ReadingBandPanel'
import { WritingBandPanel } from '@/features/profile/components/WritingBandPanel'
import { WritingCriteriaPanel } from '@/features/profile/components/WritingCriteriaPanel'

/** S-50 Thống kê: Reading mastery, what to practise and bands; Writing criteria and bands. */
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
			<PracticeRecommendationsPanel />
			<ReadingBandPanel />
			<WritingCriteriaPanel />
			<WritingBandPanel />
		</div>
	)
}
