import { type SubmitEvent, useRef, useState } from 'react'
import { useRenameExam } from '@/features/exams/api/queries'
import { examTitleError } from '@/features/exams/blankExam'
import { describeError, ValidationError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'

interface RenameExamFormProps {
	examId: number
	title: string
	/** Called when the form should close: saved or cancelled. */
	onDone: () => void
}

/** SPEC US-21: renames the exam in place of its title; the library reloads once saved. */
export function RenameExamForm({ examId, title, onDone }: RenameExamFormProps) {
	const rename = useRenameExam(examId)
	const [value, setValue] = useState(title)
	const [error, setError] = useState<string | undefined>(undefined)
	const [formError, setFormError] = useState<string | null>(null)
	const inputRef = useRef<HTMLInputElement>(null)

	function showError(message: string) {
		setError(message)
		inputRef.current?.focus()
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)

		const validation = examTitleError(value)
		if (validation !== undefined) {
			showError(validation)
			return
		}

		rename.mutate(value.trim(), {
			onSuccess: onDone,
			onError: (failure) => {
				const message = failure instanceof ValidationError ? failure.firstError('title') : undefined
				if (message !== undefined) {
					showError(message)
				} else {
					setFormError(describeError(failure))
				}
			},
		})
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-3">
			{formError !== null && <Alert variant="error">{formError}</Alert>}
			<TextField
				ref={inputRef}
				label="Tên đề"
				name="title"
				required
				value={value}
				error={error}
				onChange={(event) => {
					setValue(event.target.value)
					setError(undefined)
				}}
			/>
			<div className="flex gap-2">
				<Button type="submit" size="sm" isLoading={rename.isPending}>
					Lưu tên
				</Button>
				<Button variant="ghost" size="sm" onClick={onDone} disabled={rename.isPending}>
					Huỷ
				</Button>
			</div>
		</form>
	)
}
