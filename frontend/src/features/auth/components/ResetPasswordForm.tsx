import { type SubmitEvent, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useResetPassword } from '@/features/auth/api/queries'
import { loginNoticePath } from '@/features/auth/loginNotice'
import {
	PASSWORD_MIN_LENGTH,
	type ResetPasswordValues,
	validateResetPassword,
} from '@/features/auth/validation'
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
import { TextLink } from '@/shared/ui/TextLink'

const FIELD_ORDER = [
	'password',
	'passwordConfirmation',
] as const satisfies readonly (keyof ResetPasswordValues)[]

interface ResetPasswordFormProps {
	token: string
	email: string
}

/**
 * SPEC US-03 AC2–AC3. The broker reports a wrong, used or expired token on `email`;
 * the learner can only ask for a new link then.
 */
export function ResetPasswordForm({ token, email }: ResetPasswordFormProps) {
	const navigate = useNavigate()
	const reset = useResetPassword()
	const { values, setField, errors, setErrors } = useFormState<ResetPasswordValues>({
		password: '',
		passwordConfirmation: '',
	})
	const [formError, setFormError] = useState<string | null>(null)
	const [linkExpired, setLinkExpired] = useState(false)
	const passwordRef = useRef<HTMLInputElement>(null)
	const passwordConfirmationRef = useRef<HTMLInputElement>(null)

	function showErrors(fieldErrors: FormErrors<ResetPasswordValues>) {
		setErrors(fieldErrors)
		const fieldRefs = { password: passwordRef, passwordConfirmation: passwordConfirmationRef }
		const field = firstInvalidField(FIELD_ORDER, fieldErrors)
		if (field !== undefined) fieldRefs[field].current?.focus()
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)

		const validation = validateResetPassword(values)
		if (hasErrors(validation)) {
			showErrors(validation)
			return
		}

		reset.mutate(
			{ token, email, ...values },
			{
				onSuccess: () => {
					void navigate(loginNoticePath('password-reset'), { replace: true })
				},
				onError: (error) => {
					if (error instanceof ValidationError && error.firstError('email') !== undefined) {
						setLinkExpired(true)
						return
					}
					const password =
						error instanceof ValidationError ? error.firstError('password') : undefined
					if (password !== undefined) {
						showErrors({ password })
					} else {
						setFormError(describeError(error))
					}
				},
			},
		)
	}

	if (linkExpired) {
		return <ExpiredLink />
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
			{formError !== null && <Alert variant="error">{formError}</Alert>}

			<p className="text-sm text-slate-600">
				Tài khoản: <span className="font-medium text-slate-900">{email}</span>
			</p>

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
					setField('password', event.target.value)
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
					setField('passwordConfirmation', event.target.value)
				}}
			/>

			<Button type="submit" size="lg" fullWidth isLoading={reset.isPending}>
				Đặt lại mật khẩu
			</Button>
		</form>
	)
}

export function ExpiredLink() {
	return (
		<Alert variant="error" title="Link không còn hiệu lực">
			Link đặt lại mật khẩu sai, đã được dùng hoặc đã quá 60 phút.{' '}
			<TextLink to="/forgot-password">Gửi link mới</TextLink>
		</Alert>
	)
}
