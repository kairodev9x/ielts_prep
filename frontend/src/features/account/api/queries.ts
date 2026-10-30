import { useMutation, useQueryClient } from '@tanstack/react-query'
import { deleteAccount, updatePassword, updateProfile } from '@/features/account/api/accountApi'
import { currentLearnerQuery } from '@/features/auth/api/queries'
import { queryKeys } from '@/shared/api/queryKeys'

/** Reloads the learner afterwards, so the header shows the new name (SPEC US-02 AC2). */
export function useUpdateProfile() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: updateProfile,
		onSuccess: () => queryClient.query({ ...currentLearnerQuery, staleTime: 0 }),
	})
}

export function useUpdatePassword() {
	return useMutation({ mutationFn: updatePassword })
}

/** Drops every cached query like logging out does: nothing of the account survives (SPEC US-04 AC3). */
export function useDeleteAccount() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: deleteAccount,
		onSuccess: () => {
			queryClient.clear()
			queryClient.setQueryData(queryKeys.currentLearner, null)
		},
	})
}
