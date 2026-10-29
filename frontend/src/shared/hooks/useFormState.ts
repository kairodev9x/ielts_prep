import { useCallback, useState } from 'react'

export type FormValues<TValues> = { [TField in keyof TValues]: string }

export type FormErrors<TValues> = Partial<Record<keyof TValues, string>>

/**
 * Values and per-field errors of a small form. Editing a field clears its error,
 * so a message never sticks to input the learner has already corrected. `reset()`
 * goes back to the first values, e.g. to blank a password form once it is saved.
 */
export function useFormState<TValues extends FormValues<TValues>>(initialValues: TValues) {
	const [initial] = useState(initialValues)
	const [values, setValues] = useState(initialValues)
	const [errors, setErrors] = useState<FormErrors<TValues>>({})

	const reset = useCallback(() => {
		setValues(initial)
		setErrors({})
	}, [initial])

	const setField = useCallback(
		<TField extends keyof TValues>(field: TField, value: TValues[TField]) => {
			setValues((current) => ({ ...current, [field]: value }))
			setErrors((current) =>
				current[field] === undefined ? current : { ...current, [field]: undefined },
			)
		},
		[],
	)

	return { values, setField, errors, setErrors, reset }
}

/** First field (in display order) that has an error, to move focus there. */
export function firstInvalidField<TValues, TField extends keyof TValues>(
	order: readonly TField[],
	errors: FormErrors<TValues>,
): TField | undefined {
	return order.find((field) => errors[field] !== undefined)
}

export function hasErrors<TValues>(errors: FormErrors<TValues>): boolean {
	return Object.values(errors).some((message) => message !== undefined)
}
