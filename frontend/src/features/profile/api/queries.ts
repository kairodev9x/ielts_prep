import { useQuery } from '@tanstack/react-query'
import {
	fetchMastery,
	fetchReadingBands,
	fetchRecommendations,
} from '@/features/profile/api/statsApi'
import { queryKeys } from '@/shared/api/queryKeys'

export function useMastery() {
	return useQuery({ queryKey: queryKeys.mastery, queryFn: fetchMastery })
}

export function useReadingBands() {
	return useQuery({ queryKey: queryKeys.readingBands, queryFn: fetchReadingBands })
}

export function useRecommendations() {
	return useQuery({ queryKey: queryKeys.recommendations, queryFn: fetchRecommendations })
}
