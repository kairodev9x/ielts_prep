import { type SubmitEvent, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useStartBlankExam } from '@/features/exams/api/queries'
import { type BlankExamValues, validateBlankExam } from '@/features/exams/blankExam'
import { describeError, ValidationError } from '@/shared/api/errors'
import { type FormErrors, hasErrors, useFormState } from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { type RadioOption, RadioGroup } from '@/shared/ui/RadioGroup'
import { TextField } from '@/shared/ui/TextField'
import { type Module } from '@/types/api/exams'

const MODULE_OPTIONS: readonly RadioOption<Module>[] = [
	{ value: 'academic', label: 'Academic' },
	{ value: 'general_training', label: 'General Training' },
]

function serverErrors(error: ValidationError): FormErrors<BlankExamValues> {
	const errors: FormErrors<BlankExamValues> = {}
	const title = error.firstError('title')
	const module = error.firstError('module')
	if (title !== undefined) errors.title = title
	if (module !== undefined) errors.module = module
	return errors
}

/** SPEC US-13 AC1–AC2: name the exam, pick its module, then write it on the review screen. */
export function BlankExamForm() {
	const navigate = useNavigate()
	const start = useStartBlankExam()
	const { values, setField, errors, setErrors } = useFormState<BlankExamValues>({
		title: '',
		module: 'academic',
	})
	const [formError, setFormError] = useState<string | null>(null)
	const titleRef = useRef<HTMLInputElement>(null)

	function showErrors(fieldErrors: FormErrors<BlankExamValues>) {
		setErrors(fieldErrors)
		// The module is a radio group with a default, so only the title can be wrong.
		if (fieldErrors.title !== undefined) titleRef.current?.focus()
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)

		const validation = validateBlankExam(values)
		if (hasErrors(validation)) {
			showErrors(validation)
			return
		}

		start.mutate(
			{ title: values.title.trim(), module: values.module },
			{
				onSuccess: (draft) => {
					void navigate(`/exam-versions/${String(draft.id)}/review`)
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
			{errors.module !== undefined && <Alert variant="error">{errors.module}</Alert>}

			<TextField
				ref={titleRef}
				label="Tên đề"
				name="title"
				required
				hint="Ví dụ: Cambridge 18 – Test 2 – Reading"
				value={values.title}
				error={errors.title}
				onChange={(event) => {
					setField('title', event.target.value)
				}}
			/>

			<RadioGroup
				legend="Module"
				options={MODULE_OPTIONS}
				value={values.module}
				onChange={(module) => {
					setField('module', module)
				}}
			/>

			<Button type="submit" size="lg" className="self-start" isLoading={start.isPending}>
				Tạo bản nháp
			</Button>
		</form>
	)
}
