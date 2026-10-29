import { useAddQuestion } from '@/features/exams/api/queries'
import { structureErrorMessage } from '@/features/exams/saveErrors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'

interface AddQuestionButtonProps {
	groupId: number
	/** e.g. "Câu 1–6 · Matching headings", to tell the buttons of each group apart. */
	groupLabel: string
	/** Questions the draft can still take (ADR-0019). */
	remaining: number
}

/** SPEC US-12 AC7: a blank question at the end of the group. */
export function AddQuestionButton({ groupId, groupLabel, remaining }: AddQuestionButtonProps) {
	const add = useAddQuestion(groupId)

	return (
		<div className="flex flex-col items-start gap-2">
			<Button
				variant="secondary"
				size="sm"
				aria-label={`Thêm câu vào nhóm ${groupLabel}`}
				disabled={remaining === 0}
				isLoading={add.isPending}
				onClick={() => {
					add.mutate()
				}}
			>
				Thêm câu
			</Button>
			{remaining === 0 && <p className="text-sm text-slate-600">Đề đã đủ 40 câu.</p>}
			{add.isError && <Alert variant="error">{structureErrorMessage(add.error)}</Alert>}
		</div>
	)
}
