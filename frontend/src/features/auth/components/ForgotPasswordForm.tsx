import { type SubmitEvent, useRef, useState } from 'react'
import { useRequestPasswordReset } from '@/features/auth/api/queries'
import { type ForgotPasswordValues, validateForgotPassword } from '@/features/auth/validation'
import { describeError } from '@/shared/api/errors'
import { hasErrors, useFormState } from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'

// SPEC US-03 AC1: the same words whether or not the email has an account.
export const RESET_LINK_SENT_MESSAGE =
	'Nếu email này có tài khoản, link đặt lại mật khẩu đã được gửi. Link có hiệu lực trong 60 phút.'

/** Once sent, the form gives way to the message; the email cannot be told apart from others. */
export function ForgotPasswordForm() {
	const request = useRequestPasswordReset()
	const { values, setField, errors, setErrors } = useFormState<ForgotPasswordValues>({
		email: '',
	})
	const [formError, setFormError] = useState<string | null>(null)
	const emailRef = useRef<HTMLInputElement>(null)

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)

		const validation = validateForgotPassword(values)
		if (hasErrors(validation)) {
			setErrors(validation)
			emailRef.current?.focus()
			return
		}

		request.mutate(values.email.trim(), {
			onError: (error) => {
				setFormError(describeError(error))
			},
		})
	}

	if (request.isSuccess) {
		return <Alert variant="success">{RESET_LINK_SENT_MESSAGE}</Alert>
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
			{formError !== null && <Alert variant="error">{formError}</Alert>}

			<TextField
				ref={emailRef}
				label="Email"
				type="email"
				name="email"
				autoComplete="email"
				inputMode="email"
				required
				value={values.email}
				error={errors.email}
				onChange={(event) => {
					setField('email', event.target.value)
				}}
			/>

			<Button type="submit" size="lg" fullWidth isLoading={request.isPending}>
				Gửi link đặt lại
			</Button>
		</form>
	)
}
