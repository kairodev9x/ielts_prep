import { type FormErrors } from '@/shared/hooks/useFormState'

export const PASSWORD_MIN_LENGTH = 8
export const NAME_MAX_LENGTH = 255

export interface LoginValues {
	email: string
	password: string
}

export interface RegisterValues {
	name: string
	email: string
	password: string
	passwordConfirmation: string
}

export interface ForgotPasswordValues {
	email: string
}

export interface ResetPasswordValues {
	password: string
	passwordConfirmation: string
}

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

export function validateLogin(values: LoginValues): FormErrors<LoginValues> {
	const errors: FormErrors<LoginValues> = {}

	const email = emailError(values.email)
	if (email !== undefined) errors.email = email

	if (values.password === '') errors.password = 'Vui lòng nhập mật khẩu.'

	return errors
}

export function validateRegister(values: RegisterValues): FormErrors<RegisterValues> {
	const errors: FormErrors<RegisterValues> = {}

	const name = nameError(values.name)
	if (name !== undefined) errors.name = name

	const email = emailError(values.email)
	if (email !== undefined) errors.email = email

	const password = newPasswordError(values.password)
	if (password !== undefined) errors.password = password

	const confirmation = confirmationError(values.passwordConfirmation, values.password)
	if (confirmation !== undefined) errors.passwordConfirmation = confirmation

	return errors
}

export function validateForgotPassword(
	values: ForgotPasswordValues,
): FormErrors<ForgotPasswordValues> {
	const email = emailError(values.email)
	return email === undefined ? {} : { email }
}

export function validateResetPassword(
	values: ResetPasswordValues,
): FormErrors<ResetPasswordValues> {
	const errors: FormErrors<ResetPasswordValues> = {}

	const password = newPasswordError(values.password)
	if (password !== undefined) errors.password = password

	const confirmation = confirmationError(values.passwordConfirmation, values.password)
	if (confirmation !== undefined) errors.passwordConfirmation = confirmation

	return errors
}

/** Field rules shared by registration, the account screen and password reset. */
export function nameError(name: string): string | undefined {
	if (name.trim() === '') return 'Vui lòng nhập họ tên.'
	if (name.length > NAME_MAX_LENGTH) return `Họ tên tối đa ${NAME_MAX_LENGTH} ký tự.`
	return undefined
}

export function emailError(email: string): string | undefined {
	if (email.trim() === '') return 'Vui lòng nhập email.'
	if (!EMAIL_PATTERN.test(email.trim())) return 'Email không hợp lệ.'
	return undefined
}

export function newPasswordError(password: string): string | undefined {
	if (password === '') return 'Vui lòng nhập mật khẩu.'
	if (password.length < PASSWORD_MIN_LENGTH)
		return `Mật khẩu cần ít nhất ${PASSWORD_MIN_LENGTH} ký tự.`
	return undefined
}

export function confirmationError(confirmation: string, password: string): string | undefined {
	if (confirmation === '') return 'Vui lòng nhập lại mật khẩu.'
	if (confirmation !== password) return 'Mật khẩu nhập lại không khớp.'
	return undefined
}
