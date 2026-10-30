import { type PasswordChangeValues, type ProfileValues } from '@/features/account/validation'
import { apiRequest } from '@/shared/api/client'

/** Fortify answers both with an empty 200; the learner is read again from /api/me. */
export async function updateProfile(input: ProfileValues): Promise<void> {
	await apiRequest('/api/user/profile-information', { method: 'PUT', body: input })
}

export async function updatePassword(input: PasswordChangeValues): Promise<void> {
	await apiRequest('/api/user/password', {
		method: 'PUT',
		body: {
			current_password: input.currentPassword,
			password: input.password,
			password_confirmation: input.passwordConfirmation,
		},
	})
}

/** SPEC US-04: the current password confirms; the server ends the session (204). */
export async function deleteAccount(password: string): Promise<void> {
	await apiRequest('/api/user', { method: 'DELETE', body: { password } })
}
