import { useRestoreExam } from '@/features/exams/api/queries'
import { describeError } from '@/shared/api/errors'
import { MODULE_LABELS } from '@/shared/ielts/modules'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { type ExamSummary } from '@/types/api/exams'

/** One archived exam (SPEC US-22 AC2): what it was, and the way back to the library. */
export function ArchivedExamItem({ exam }: { exam: ExamSummary }) {
	const restore = useRestoreExam(exam.id)
	const titleId = `archived-exam-${String(exam.id)}-title`

	return (
		<article aria-labelledby={titleId} className="flex flex-col gap-3 p-4 sm:p-5">
			<div className="flex flex-wrap items-center justify-between gap-3">
				<div className="space-y-0.5">
					<h3 id={titleId} className="text-sm font-semibold text-slate-900">
						{exam.title}
					</h3>
					<p className="text-sm text-slate-600">
						{MODULE_LABELS[exam.module]} ·{' '}
						{exam.attemptCount === 0
							? 'Chưa làm lần nào'
							: `Đã làm ${String(exam.attemptCount)} lần`}
					</p>
				</div>
				<Button
					variant="secondary"
					size="sm"
					aria-describedby={titleId}
					isLoading={restore.isPending}
					onClick={() => {
						restore.mutate()
					}}
				>
					Hiện lại
				</Button>
			</div>
			{restore.isError && <Alert variant="error">{describeError(restore.error)}</Alert>}
		</article>
	)
}
