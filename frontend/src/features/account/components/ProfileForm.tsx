import { type SubmitEvent, useRef, useState } from 'react'
import { useUpdateProfile } from '@/features/account/api/queries'
import { type ProfileValues, validateProfile } from '@/features/account/validation'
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
import { type Learner } from '@/types/api/learner'

const FIELD_ORDER = ['name', 'email'] as const satisfies readonly (keyof ProfileValues)[]

export const EMAIL_IN_USE_MESSAGE = 'Email này đã được dùng cho tài khoản khác.'

/** Client validation covers the format, so a server error on email means another account has it. */
function serverErrors(error: ValidationError): FormErrors<ProfileValues> {
	const errors: FormErrors<ProfileValues> = {}
	const name = error.firstError('name')
	if (name !== undefined) errors.name = name
	if (error.firstError('email') !== undefined) errors.email = EMAIL_IN_USE_MESSAGE
	return errors
}

interface ProfileFormProps {
	learner: Learner
}

/** SPEC US-02 AC1–AC2: name and email; the header picks up the new name once saved. */
export function ProfileForm({ learner }: ProfileFormProps) {
	const update = useUpdateProfile()
	const { values, setField, errors, setErrors } = useFormState<ProfileValues>({
		name: learner.name,
		email: learner.email,
	})
	const [formError, setFormError] = useState<string | null>(null)
	const [saved, setSaved] = useState(false)
	const nameRef = useRef<HTMLInputElement>(null)
	const emailRef = useRef<HTMLInputElement>(null)

	function showErrors(fieldErrors: FormErrors<ProfileValues>) {
		setErrors(fieldErrors)
		const fieldRefs = { name: nameRef, email: emailRef }
		const field = firstInvalidField(FIELD_ORDER, fieldErrors)
		if (field !== undefined) fieldRefs[field].current?.focus()
	}

	function edit(field: keyof ProfileValues, value: string) {
		setField(field, value)
		setSaved(false)
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)
		setSaved(false)

		const validation = validateProfile(values)
		if (hasErrors(validation)) {
			showErrors(validation)
			return
		}

		update.mutate(
			{ name: values.name.trim(), email: values.email.trim() },
			{
				onSuccess: () => {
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
			},
		)
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
			{formError !== null && <Alert variant="error">{formError}</Alert>}
			{saved && <Alert variant="success">Đã lưu thông tin.</Alert>}

			<TextField
				ref={nameRef}
				label="Họ tên"
				name="name"
				autoComplete="name"
				required
				value={values.name}
				error={errors.name}
				onChange={(event) => {
					edit('name', event.target.value)
				}}
			/>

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
					edit('email', event.target.value)
				}}
			/>

			<div>
				<Button type="submit" isLoading={update.isPending}>
					Lưu thông tin
				</Button>
			</div>
		</form>
	)
}
