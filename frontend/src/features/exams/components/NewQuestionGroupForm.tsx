import { type SubmitEvent, useRef } from 'react'
import { useAddQuestionGroup } from '@/features/exams/api/queries'
import { type NewGroupValues, validateNewGroup } from '@/features/exams/draftStructure'
import { structureErrorMessage } from '@/features/exams/saveErrors'
import { firstInvalidField, hasErrors, useFormState } from '@/shared/hooks/useFormState'
import { QUESTION_TYPE_LABELS, QUESTION_TYPES } from '@/shared/ielts/questionTypes'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { SelectField } from '@/shared/ui/SelectField'
import { TextAreaField } from '@/shared/ui/TextAreaField'
import { TextField } from '@/shared/ui/TextField'

const FIELD_ORDER = [
	'instruction',
	'questionCount',
] as const satisfies readonly (keyof NewGroupValues)[]

const typeOptions = QUESTION_TYPES.map((type) => ({
	value: type,
	label: QUESTION_TYPE_LABELS[type],
}))

interface NewQuestionGroupFormProps {
	id: string
	sectionId: number
	passageLabel: string
	remaining: number
	/** The group was added, or the learner gave up. */
	onDone: () => void
}

/** The fields of a new group; unmounted when closed, so it always opens empty. */
export function NewQuestionGroupForm({
	id,
	sectionId,
	passageLabel,
	remaining,
	onDone,
}: NewQuestionGroupFormProps) {
	const add = useAddQuestionGroup(sectionId)
	const { values, setField, errors, setErrors } = useFormState<NewGroupValues>({
		questionType: 'true_false_not_given',
		instruction: '',
		questionCount: '',
	})
	const instructionRef = useRef<HTMLTextAreaElement>(null)
	const countRef = useRef<HTMLInputElement>(null)

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()

		const validation = validateNewGroup(values, remaining)
		if (hasErrors(validation)) {
			setErrors(validation)
			const fieldRefs = { instruction: instructionRef, questionCount: countRef }
			const field = firstInvalidField(FIELD_ORDER, validation)
			if (field !== undefined) fieldRefs[field].current?.focus()
			return
		}

		add.mutate(
			{
				questionType: values.questionType,
				instruction: values.instruction.trim(),
				questionCount: Number(values.questionCount),
			},
			{ onSuccess: onDone },
		)
	}

	return (
		<form
			id={id}
			noValidate
			onSubmit={handleSubmit}
			aria-label={`Nhóm câu mới cho ${passageLabel}`}
			className="flex flex-col gap-4 rounded-2xl border border-dashed border-slate-300 bg-white p-4 sm:p-5"
		>
			<SelectField
				label="Dạng câu"
				options={typeOptions}
				value={values.questionType}
				onChange={(questionType) => {
					setField('questionType', questionType)
				}}
			/>
			<TextAreaField
				ref={instructionRef}
				label="Hướng dẫn"
				rows={3}
				required
				hint='Chép nguyên văn, kể cả giới hạn từ ("NO MORE THAN TWO WORDS").'
				value={values.instruction}
				error={errors.instruction}
				onChange={(event) => {
					setField('instruction', event.target.value)
				}}
			/>
			<TextField
				ref={countRef}
				label="Số câu"
				type="number"
				inputMode="numeric"
				min={1}
				max={remaining}
				required
				hint={`Các câu được tạo trống để điền nội dung và đáp án sau. Còn thêm được ${String(remaining)} câu.`}
				value={values.questionCount}
				error={errors.questionCount}
				onChange={(event) => {
					setField('questionCount', event.target.value)
				}}
			/>
			{add.isError && <Alert variant="error">{structureErrorMessage(add.error)}</Alert>}
			<div className="flex gap-2">
				<Button type="submit" isLoading={add.isPending}>
					Thêm nhóm
				</Button>
				<Button variant="ghost" onClick={onDone} disabled={add.isPending}>
					Huỷ
				</Button>
			</div>
		</form>
	)
}
