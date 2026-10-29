import {
	confirmationError,
	emailError,
	nameError,
	newPasswordError,
} from '@/features/auth/validation'
import { type FormErrors } from '@/shared/hooks/useFormState'

export interface ProfileValues {
	name: string
	email: string
}

export interface PasswordChangeValues {
	currentPassword: string
	password: string
	passwordConfirmation: string
}

export function validateProfile(values: ProfileValues): FormErrors<ProfileValues> {
	const errors: FormErrors<ProfileValues> = {}

	const name = nameError(values.name)
	if (name !== undefined) errors.name = name

	const email = emailError(values.email)
	if (email !== undefined) errors.email = email

	return errors
}

export function validatePasswordChange(
	values: PasswordChangeValues,
): FormErrors<PasswordChangeValues> {
	const errors: FormErrors<PasswordChangeValues> = {}

	if (values.currentPassword === '') errors.currentPassword = 'Vui lòng nhập mật khẩu hiện tại.'

	const password = newPasswordError(values.password)
	if (password !== undefined) errors.password = password

	const confirmation = confirmationError(values.passwordConfirmation, values.password)
	if (confirmation !== undefined) errors.passwordConfirmation = confirmation

	return errors
}
