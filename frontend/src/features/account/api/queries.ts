import { useMutation, useQueryClient } from '@tanstack/react-query'
import { updatePassword, updateProfile } from '@/features/account/api/accountApi'
import { currentLearnerQuery } from '@/features/auth/api/queries'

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
