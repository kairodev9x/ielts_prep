import {
	queryOptions,
	useInfiniteQuery,
	useMutation,
	useQuery,
	useQueryClient,
} from '@tanstack/react-query'
import {
	fetchAttempt,
	fetchAttemptHistory,
	fetchAttemptResult,
	fetchAttemptsInProgress,
	startAttempt,
	type StartAttemptInput,
	submitAttempt,
} from '@/features/practice/api/practiceApi'
import { type AttemptHistoryFilter } from '@/features/practice/attemptHistoryFilter'
import { queryKeys } from '@/shared/api/queryKeys'

export function attemptQuery(id: number) {
	return queryOptions({
		queryKey: queryKeys.attempt(id),
		queryFn: () => fetchAttempt(id),
		// The sheet is local state once open; refetching would not add anything.
		staleTime: Infinity,
	})
}

export function useAttemptsInProgress() {
	return useQuery({ queryKey: queryKeys.attemptsInProgress, queryFn: fetchAttemptsInProgress })
}

/** SPEC US-34 AC4: pages of 20; "Xem thêm" loads the next while there is one. */
export function useAttemptHistory(filter: AttemptHistoryFilter) {
	return useInfiniteQuery({
		queryKey: queryKeys.attemptHistoryPage(filter.examId, filter.mode),
		queryFn: ({ pageParam }) => fetchAttemptHistory(filter, pageParam),
		initialPageParam: 1,
		getNextPageParam: (last) => last.nextPage ?? undefined,
	})
}

export function useAttempt(id: number) {
	return useQuery(attemptQuery(id))
}

export function useAttemptResult(id: number) {
	return useQuery({
		queryKey: queryKeys.attemptResult(id),
		queryFn: () => fetchAttemptResult(id),
		staleTime: Infinity,
	})
}

export function useStartAttempt() {
	return useMutation({ mutationFn: (input: StartAttemptInput) => startAttempt(input) })
}

export function useSubmitAttempt(id: number) {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: () => submitAttempt(id),
		onSuccess: () => {
			queryClient.removeQueries({ queryKey: queryKeys.attempt(id) })
			void queryClient.invalidateQueries({ queryKey: queryKeys.attemptsInProgress })
			void queryClient.invalidateQueries({ queryKey: queryKeys.attemptHistory })
		},
	})
}
