import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  fetchWritingBands,
  fetchWritingCriteria,
  fetchWritingSubmission,
  fetchWritingSubmissions,
  retryGrading,
  submitEssay,
  type SubmitEssayInput,
} from '@/features/writing/api/writingApi'
import { isGradingPending } from '@/features/writing/essay'
import { queryKeys } from '@/shared/api/queryKeys'

/** SPEC US-40 AC4: the result screen refreshes while the essay is being graded. */
export const GRADING_POLL_INTERVAL_MS = 3000

export function useWritingSubmission(id: number) {
  return useQuery({
    queryKey: queryKeys.writingSubmission(id),
    queryFn: () => fetchWritingSubmission(id),
    refetchInterval: (query) =>
      query.state.data !== undefined && isGradingPending(query.state.data.status)
        ? GRADING_POLL_INTERVAL_MS
        : false,
  })
}

export function useWritingSubmissions() {
  return useQuery({ queryKey: queryKeys.writingSubmissions, queryFn: fetchWritingSubmissions })
}

export function useWritingCriteria() {
  return useQuery({ queryKey: queryKeys.writingCriteria, queryFn: fetchWritingCriteria })
}

export function useWritingBands() {
  return useQuery({ queryKey: queryKeys.writingBands, queryFn: fetchWritingBands })
}

export function useSubmitEssay() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (input: SubmitEssayInput) => submitEssay(input),
    onSuccess: (submission) => {
      queryClient.setQueryData(queryKeys.writingSubmission(submission.id), submission)
      void queryClient.invalidateQueries({ queryKey: queryKeys.writingSubmissions })
    },
  })
}

export function useRetryGrading(id: number) {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: () => retryGrading(id),
    onSuccess: (submission) => {
      queryClient.setQueryData(queryKeys.writingSubmission(id), submission)
    },
  })
}
