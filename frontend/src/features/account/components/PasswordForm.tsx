import { type SubmitEvent, useRef, useState } from 'react'
import { useUpdatePassword } from '@/features/account/api/queries'
import { type PasswordChangeValues, validatePasswordChange } from '@/features/account/validation'
import { PASSWORD_MIN_LENGTH } from '@/features/auth/validation'
import { describeError, ValidationError } from '@/shared/api/errors'
import {
	type FormErrors,
	firstInvalidField,
	hasErrors,
	useFormState,
} from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'

const FIELD_ORDER = [
	'currentPassword',
	'password',
	'passwordConfirmation',
] as const satisfies readonly (keyof PasswordChangeValues)[]

export const WRONG_CURRENT_PASSWORD_MESSAGE = 'Mật khẩu hiện tại không đúng.'

/** Client validation covers the new password, so a server error on the current one means it is wrong. */
function serverErrors(error: ValidationError): FormErrors<PasswordChangeValues> {
	const errors: FormErrors<PasswordChangeValues> = {}
	if (error.firstError('current_password') !== undefined) {
		errors.currentPassword = WRONG_CURRENT_PASSWORD_MESSAGE
	}
	const password = error.firstError('password')
	if (password !== undefined) errors.password = password
	return errors
}

/** SPEC US-02 AC1–AC3: the form blanks itself once the password is changed. */
export function PasswordForm() {
	const update = useUpdatePassword()
	const { values, setField, errors, setErrors, reset } = useFormState<PasswordChangeValues>({
		currentPassword: '',
		password: '',
		passwordConfirmation: '',
	})
	const [formError, setFormError] = useState<string | null>(null)
	const [saved, setSaved] = useState(false)
	const currentPasswordRef = useRef<HTMLInputElement>(null)
	const passwordRef = useRef<HTMLInputElement>(null)
	const passwordConfirmationRef = useRef<HTMLInputElement>(null)

	function showErrors(fieldErrors: FormErrors<PasswordChangeValues>) {
		setErrors(fieldErrors)
		const fieldRefs = {
			currentPassword: currentPasswordRef,
			password: passwordRef,
			passwordConfirmation: passwordConfirmationRef,
		}
		const field = firstInvalidField(FIELD_ORDER, fieldErrors)
		if (field !== undefined) fieldRefs[field].current?.focus()
	}

	function edit(field: keyof PasswordChangeValues, value: string) {
		setField(field, value)
		setSaved(false)
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)
		setSaved(false)

		const validation = validatePasswordChange(values)
		if (hasErrors(validation)) {
			showErrors(validation)
			return
		}

		update.mutate(values, {
			onSuccess: () => {
				reset()
				setSaved(true)
			},
			onError: (error) => {
				const fieldErrors = error instanceof ValidationError ? serverErrors(error) : {}
				if (hasErrors(fieldErrors)) {
					showErrors(fieldErrors)
				} else {
					setFormError(describeError(error))
				}
			},
		})
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
			{formError !== null && <Alert variant="error">{formError}</Alert>}
			{saved && <Alert variant="success">Đã đổi mật khẩu.</Alert>}

			<TextField
				ref={currentPasswordRef}
				label="Mật khẩu hiện tại"
				type="password"
				name="current_password"
				autoComplete="current-password"
				required
				value={values.currentPassword}
				error={errors.currentPassword}
				onChange={(event) => {
					edit('currentPassword', event.target.value)
				}}
			/>

			<TextField
				ref={passwordRef}
				label="Mật khẩu mới"
				type="password"
				name="password"
				autoComplete="new-password"
				required
				hint={`Ít nhất ${PASSWORD_MIN_LENGTH} ký tự.`}
				value={values.password}
				error={errors.password}
				onChange={(event) => {
					edit('password', event.target.value)
				}}
			/>

			<TextField
				ref={passwordConfirmationRef}
				label="Nhập lại mật khẩu mới"
				type="password"
				name="password_confirmation"
				autoComplete="new-password"
				required
				value={values.passwordConfirmation}
				error={errors.passwordConfirmation}
				onChange={(event) => {
					edit('passwordConfirmation', event.target.value)
				}}
			/>

			<div>
				<Button type="submit" isLoading={update.isPending}>
					Đổi mật khẩu
				</Button>
			</div>
		</form>
	)
}
