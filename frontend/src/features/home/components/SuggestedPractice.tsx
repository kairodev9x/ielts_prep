import { useRecommendations } from '@/features/profile/api/queries'
import { PracticeRecommendationList } from '@/features/profile/components/PracticeRecommendationList'

/**
 * SPEC US-51 AC5: the best passage for each weak Reading type. Hidden while loading, on
 * error and when there is no weakness, like the other home sections.
 */
export function SuggestedPractice() {
	const recommendations = useRecommendations()
	if (recommendations.data === undefined || recommendations.data.length === 0) return null

	return <PracticeRecommendationList recommendations={recommendations.data} passagesPerType={1} />
}
