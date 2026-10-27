import { useRecommendations } from '@/features/profile/api/queries'
import { PracticeRecommendationList } from '@/features/profile/components/PracticeRecommendationList'
import { describeError } from '@/shared/api/errors'
import { ErrorState } from '@/shared/ui/ErrorState'
import { ListSkeleton } from '@/shared/ui/Skeleton'

/** S-50: every recommendation (SPEC US-51 AC5); nothing while there is no Reading weakness. */
export function PracticeRecommendationsPanel() {
	const recommendations = useRecommendations()

	if (recommendations.isPending) {
		return <ListSkeleton label="Đang tải gợi ý luyện tập…" rows={2} />
	}
	if (recommendations.isError) {
		return (
			<ErrorState
				message={describeError(recommendations.error)}
				onRetry={() => {
					void recommendations.refetch()
				}}
			/>
		)
	}
	if (recommendations.data.length === 0) return null

	return <PracticeRecommendationList recommendations={recommendations.data} />
}
