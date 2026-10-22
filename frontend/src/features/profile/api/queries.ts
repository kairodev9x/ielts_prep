import { useQuery } from '@tanstack/react-query'
import { fetchMastery, fetchReadingBands } from '@/features/profile/api/statsApi'
import { queryKeys } from '@/shared/api/queryKeys'

export function useMastery() {
  return useQuery({ queryKey: queryKeys.mastery, queryFn: fetchMastery })
}

export function useReadingBands() {
  return useQuery({ queryKey: queryKeys.readingBands, queryFn: fetchReadingBands })
}
