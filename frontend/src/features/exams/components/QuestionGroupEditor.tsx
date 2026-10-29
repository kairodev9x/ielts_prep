import { type SubmitEvent, useId, useState } from 'react'
import { useRemoveQuestionGroup, useReviseQuestionGroup } from '@/features/exams/api/queries'
import { AddQuestionButton } from '@/features/exams/components/AddQuestionButton'
import { OptionsEditor } from '@/features/exams/components/OptionsEditor'
import { QuestionEditor } from '@/features/exams/components/QuestionEditor'
import { RemoveControl } from '@/features/exams/components/RemoveControl'
import { SaveBar } from '@/features/exams/components/SaveBar'
import { questionNeedsReview } from '@/features/exams/draftReview'
import { wordLimitText } from '@/shared/ielts/wordLimit'
import { cleanOptions, sameOptions } from '@/features/exams/editorValues'
import { QUESTION_TYPE_LABELS, QUESTION_TYPES } from '@/shared/ielts/questionTypes'
import { saveErrorMessage, structureErrorMessage } from '@/features/exams/saveErrors'
import { SelectField } from '@/shared/ui/SelectField'
import { TextAreaField } from '@/shared/ui/TextAreaField'
import { type QuestionGroup } from '@/types/api/exams'

interface QuestionGroupEditorProps {
	versionId: number
	group: QuestionGroup
	readOnly: boolean
	onlyNeedsReview: boolean
	/** Questions the draft can still take (ADR-0019). */
	remaining: number
}

const typeOptions = QUESTION_TYPES.map((type) => ({
	value: type,
	label: QUESTION_TYPE_LABELS[type],
}))

function questionRange(group: QuestionGroup): string {
	const numbers = group.questions.map((question) => question.number)
	if (numbers.length === 0) return 'Chưa có câu'
	const first = Math.min(...numbers)
	const last = Math.max(...numbers)
	return first === last ? `Câu ${String(first)}` : `Câu ${String(first)}–${String(last)}`
}

/**
 * A question group: type, instruction (which sets the word limit) and shared options,
 * followed by its questions. In a draft the group and its questions can be removed and
 * questions added (SPEC US-12 AC7).
 */
export function QuestionGroupEditor({
	versionId,
	group,
	readOnly,
	onlyNeedsReview,
	remaining,
}: QuestionGroupEditorProps) {
	const revise = useReviseQuestionGroup(versionId, group.id)
	const remove = useRemoveQuestionGroup(group.id)
	const label = `${questionRange(group)} · ${QUESTION_TYPE_LABELS[group.questionType]}`
	const [questionType, setQuestionType] = useState(group.questionType)
	const [instruction, setInstruction] = useState(group.instruction)
	const [options, setOptions] = useState(group.options ?? [])
	const headingId = useId()

	const isDirty =
		questionType !== group.questionType ||
		instruction.trim() !== group.instruction ||
		!sameOptions(cleanOptions(options), group.options)
	const hiddenByFilter = onlyNeedsReview && !group.questions.some(questionNeedsReview)

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		revise.mutate({ questionType, instruction: instruction.trim(), options: cleanOptions(options) })
	}

	return (
		<section
			aria-labelledby={headingId}
			hidden={hiddenByFilter}
			className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5"
		>
			<div className="flex items-start justify-between gap-3">
				<h3 id={headingId} className="text-base font-semibold text-slate-900">
					{label}
				</h3>
				{!readOnly && (
					<RemoveControl
						label={`Xoá nhóm ${label}`}
						title="Xoá nhóm câu này?"
						isRemoving={remove.isPending}
						error={remove.isError ? structureErrorMessage(remove.error) : null}
						onConfirm={(close) => {
							remove.mutate(undefined, { onSettled: close })
						}}
					>
						{`${label}: nhóm và ${String(group.questions.length)} câu của nó sẽ bị xoá, kể cả đáp án đã nhập. Các câu phía sau được đánh số lại.`}
					</RemoveControl>
				)}
			</div>

			<form
				noValidate
				onSubmit={handleSubmit}
				aria-label="Nhóm câu"
				className="flex flex-col gap-4"
			>
				<fieldset disabled={readOnly} className="flex flex-col gap-4">
					<SelectField
						label="Dạng câu"
						options={typeOptions}
						value={questionType}
						onChange={setQuestionType}
					/>
					<TextAreaField
						label="Hướng dẫn"
						rows={3}
						hint={`Giới hạn từ đọc từ hướng dẫn. ${wordLimitText(group.wordLimit)}`}
						value={instruction}
						onChange={(event) => {
							setInstruction(event.target.value)
						}}
					/>
					<OptionsEditor
						legend="Lựa chọn dùng chung của nhóm"
						options={options}
						onChange={setOptions}
					/>
				</fieldset>
				{!readOnly && (
					<SaveBar
						isDirty={isDirty}
						isSaving={revise.isPending}
						justSaved={revise.isSuccess}
						error={revise.isError ? saveErrorMessage(revise.error, 'group') : null}
					/>
				)}
			</form>

			<div className="flex flex-col gap-3">
				{group.questions.map((question) => (
					<QuestionEditor
						key={question.id}
						versionId={versionId}
						group={group}
						question={question}
						readOnly={readOnly}
						hidden={onlyNeedsReview && !questionNeedsReview(question)}
					/>
				))}
				{!readOnly && (
					<AddQuestionButton groupId={group.id} groupLabel={label} remaining={remaining} />
				)}
			</div>
		</section>
	)
}
