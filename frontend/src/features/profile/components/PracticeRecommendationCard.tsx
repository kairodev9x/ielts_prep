import { useId } from 'react'
import { RecommendedPassageItem } from '@/features/profile/components/RecommendedPassageItem'
import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { percent } from '@/shared/lib/bandChart'
import { TextLink } from '@/shared/ui/TextLink'
import { type PracticeRecommendation } from '@/types/api/stats'

interface PracticeRecommendationCardProps {
	recommendation: PracticeRecommendation
	/** How many of the recommended passages to show, best first. */
	limit?: number
}

/** SPEC US-51: one weak question type and the passages to practise it on. */
export function PracticeRecommendationCard({
	recommendation,
	limit,
}: PracticeRecommendationCardProps) {
	const headingId = useId()
	const passages = recommendation.passages.slice(0, limit)

	return (
		<article
			aria-labelledby={headingId}
			className="flex flex-col gap-3 rounded-2xl border border-danger-200 bg-danger-50 p-4"
		>
			<div className="flex flex-wrap items-baseline justify-between gap-2">
				<h3 id={headingId} className="font-medium text-slate-900">
					{QUESTION_TYPE_LABELS[recommendation.questionType]}
				</h3>
				<p className="text-sm text-slate-700 tabular-nums">
					{percent(recommendation.mastery)} đúng · {recommendation.sampleSize} câu
				</p>
			</div>
			{passages.length === 0 ? (
				<p className="text-sm text-slate-700">
					Chưa có đề nào có dạng câu này. <TextLink to="/imports/new">Import thêm đề</TextLink>
				</p>
			) : (
				<ol className="flex flex-col gap-2">
					{passages.map((passage) => (
						<RecommendedPassageItem key={passage.sectionId} passage={passage} />
					))}
				</ol>
			)}
		</article>
	)
}
