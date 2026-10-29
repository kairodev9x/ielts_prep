import { type SubmitEvent, useId, useState } from 'react'
import { useRemoveQuestion, useReviseQuestion } from '@/features/exams/api/queries'
import { AcceptedAnswersField } from '@/features/exams/components/AcceptedAnswersField'
import { OptionsEditor } from '@/features/exams/components/OptionsEditor'
import { RemoveControl } from '@/features/exams/components/RemoveControl'
import { SaveBar } from '@/features/exams/components/SaveBar'
import { answerChoices, questionNeedsReview } from '@/features/exams/draftReview'
import {
	cleanAnswers,
	cleanOptions,
	nullIfBlank,
	sameAnswers,
	sameOptions,
} from '@/features/exams/editorValues'
import { saveErrorMessage, structureErrorMessage } from '@/features/exams/saveErrors'
import { Badge } from '@/shared/ui/Badge'
import { TextAreaField } from '@/shared/ui/TextAreaField'
import { type Question, type QuestionGroup } from '@/types/api/exams'

interface QuestionEditorProps {
	versionId: number
	group: QuestionGroup
	question: Question
	readOnly: boolean
	/** Hidden by the "needs review" filter; kept mounted so unsaved input survives. */
	hidden: boolean
}

/** One question: its text, its own options (multiple choice) and its accepted answers. */
export function QuestionEditor({
	versionId,
	group,
	question,
	readOnly,
	hidden,
}: QuestionEditorProps) {
	const revise = useReviseQuestion(versionId, question.id)
	const remove = useRemoveQuestion(question.id)
	const [prompt, setPrompt] = useState(question.prompt ?? '')
	const [options, setOptions] = useState(question.options ?? [])
	const [answers, setAnswers] = useState(question.acceptedAnswers)
	const headingId = useId()

	const ownOptions = cleanOptions(options)
	const isDirty =
		nullIfBlank(prompt) !== question.prompt ||
		!sameOptions(ownOptions, question.options) ||
		!sameAnswers(cleanAnswers(answers), question.acceptedAnswers)
	const showOwnOptions = question.options !== null || group.questionType === 'multiple_choice'
	// The choices follow the options being edited, so new letters can be ticked before saving.
	const choices = answerChoices(group.questionType, group, { ...question, options: ownOptions })

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		revise.mutate({
			prompt: nullIfBlank(prompt),
			options: ownOptions,
			acceptedAnswers: cleanAnswers(answers),
		})
	}

	return (
		<form
			noValidate
			onSubmit={handleSubmit}
			aria-labelledby={headingId}
			hidden={hidden}
			className="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4"
		>
			<div className="flex items-center justify-between gap-3">
				<h4 id={headingId} className="text-sm font-semibold text-slate-900">
					Câu {question.number}
				</h4>
				<div className="flex items-start gap-2">
					{questionNeedsReview(question) && <Badge tone="danger">Chưa có đáp án</Badge>}
					{!readOnly && (
						<RemoveControl
							label={`Xoá câu ${String(question.number)}`}
							title={`Xoá câu ${String(question.number)}?`}
							isRemoving={remove.isPending}
							error={remove.isError ? structureErrorMessage(remove.error) : null}
							onConfirm={(close) => {
								remove.mutate(undefined, { onSettled: close })
							}}
						>
							Câu này và đáp án của nó sẽ bị xoá. Các câu phía sau được đánh số lại.
						</RemoveControl>
					)}
				</div>
			</div>

			<fieldset disabled={readOnly} className="flex flex-col gap-4">
				<TextAreaField
					label={`Nội dung câu ${String(question.number)}`}
					rows={2}
					value={prompt}
					onChange={(event) => {
						setPrompt(event.target.value)
					}}
				/>
				{showOwnOptions && (
					<OptionsEditor
						legend={`Lựa chọn của câu ${String(question.number)}`}
						options={options}
						onChange={setOptions}
					/>
				)}
				<AcceptedAnswersField
					questionNumber={question.number}
					choices={choices}
					wordLimit={group.wordLimit}
					answers={answers}
					onChange={setAnswers}
				/>
			</fieldset>

			{!readOnly && (
				<SaveBar
					isDirty={isDirty}
					isSaving={revise.isPending}
					justSaved={revise.isSuccess}
					error={revise.isError ? saveErrorMessage(revise.error, 'question') : null}
				/>
			)}
		</form>
	)
}
