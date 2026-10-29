import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
	fetchCurrentLearner,
	login,
	logout,
	register,
	requestPasswordReset,
	resetPassword,
	type LoginInput,
	type RegisterInput,
} from '@/features/auth/api/authApi'
import { queryKeys } from '@/shared/api/queryKeys'

export const currentLearnerQuery = queryOptions({
	queryKey: queryKeys.currentLearner,
	queryFn: fetchCurrentLearner,
	staleTime: 5 * 60 * 1000,
})

export function useCurrentLearner() {
	return useQuery(currentLearnerQuery)
}

/** Logs in, then reloads the learner; RequireGuest sees the session and navigates on. */
export function useLogin() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (input: LoginInput) => login(input),
		onSuccess: () => queryClient.query({ ...currentLearnerQuery, staleTime: 0 }),
	})
}

export function useRegister() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (input: RegisterInput) => register(input),
		onSuccess: () => queryClient.query({ ...currentLearnerQuery, staleTime: 0 }),
	})
}

export function useRequestPasswordReset() {
	return useMutation({ mutationFn: requestPasswordReset })
}

/** Does not log in: the learner then logs in with the new password (SPEC US-03 AC2). */
export function useResetPassword() {
	return useMutation({ mutationFn: resetPassword })
}

/** Logs out and drops every cached query, so no learner data survives the session (SPEC US-01 AC4). */
export function useLogout() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: logout,
		onSuccess: () => {
			queryClient.clear()
			queryClient.setQueryData(queryKeys.currentLearner, null)
		},
	})
}
