import { useId, useRef, useState } from 'react'
import { NewQuestionGroupForm } from '@/features/exams/components/NewQuestionGroupForm'
import { Button } from '@/shared/ui/Button'

interface AddQuestionGroupFormProps {
	sectionId: number
	/** "Passage 2" */
	passageLabel: string
	/** Questions the draft can still take (ADR-0019). */
	remaining: number
}

/**
 * SPEC US-12 AC7: opens a form for a group of blank questions at the end of the passage.
 * Their answers are filled in afterwards, like any question flagged "needs review".
 */
export function AddQuestionGroupForm({
	sectionId,
	passageLabel,
	remaining,
}: AddQuestionGroupFormProps) {
	const [open, setOpen] = useState(false)
	const formId = useId()
	const toggleRef = useRef<HTMLButtonElement>(null)

	return (
		<div className="flex flex-col items-start gap-3">
			<Button
				ref={toggleRef}
				variant="secondary"
				aria-expanded={open}
				aria-controls={open ? formId : undefined}
				disabled={remaining === 0}
				onClick={() => {
					setOpen((current) => !current)
				}}
			>
				Thêm nhóm câu vào {passageLabel}
			</Button>
			{remaining === 0 && <p className="text-sm text-slate-600">Đề đã đủ 40 câu.</p>}
			{open && (
				<NewQuestionGroupForm
					id={formId}
					sectionId={sectionId}
					passageLabel={passageLabel}
					remaining={remaining}
					onDone={() => {
						setOpen(false)
						// The form and its buttons are gone: give focus back to what opened it.
						toggleRef.current?.focus()
					}}
				/>
			)}
		</div>
	)
}
