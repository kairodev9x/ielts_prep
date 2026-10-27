import { useId } from 'react'
import { PracticeRecommendationCard } from '@/features/profile/components/PracticeRecommendationCard'
import { type PracticeRecommendation } from '@/types/api/stats'

interface PracticeRecommendationListProps {
	recommendations: PracticeRecommendation[]
	/** Passages shown per weak type; all of them when left out. */
	passagesPerType?: number
}

/** SPEC US-51: what to practise for each weak Reading question type, weakest first. */
export function PracticeRecommendationList({
	recommendations,
	passagesPerType,
}: PracticeRecommendationListProps) {
	const headingId = useId()

	return (
		<section aria-labelledby={headingId} className="flex flex-col gap-3">
			<div>
				<h2 id={headingId} className="text-base font-semibold text-slate-900">
					Gợi ý luyện tập
				</h2>
				<p className="text-sm text-slate-600">
					Passage có nhiều câu thuộc dạng bạn đang yếu, ưu tiên bài chưa làm gần đây.
				</p>
			</div>
			<div className="flex flex-col gap-3">
				{recommendations.map((recommendation) => (
					<PracticeRecommendationCard
						key={recommendation.questionType}
						recommendation={recommendation}
						limit={passagesPerType}
					/>
				))}
			</div>
		</section>
	)
}
