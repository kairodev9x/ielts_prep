import { useId, useState } from 'react'
import { useArchivedExams } from '@/features/exams/api/queries'
import { ArchivedExamItem } from '@/features/exams/components/ArchivedExamItem'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'

/**
 * "Đề đã ẩn (N)" under the library (SPEC US-22 AC2), closed by default. Nothing shows
 * while loading or when no exam is archived; a failure says so without hiding the library.
 */
export function ArchivedExams() {
	const archived = useArchivedExams()
	const [open, setOpen] = useState(false)
	const listId = useId()

	if (archived.isPending) return null

	if (archived.isError) {
		return (
			<Alert variant="error">
				Không tải được danh sách đề đã ẩn: {describeError(archived.error)}{' '}
				<button
					type="button"
					className="font-medium underline underline-offset-4"
					onClick={() => {
						void archived.refetch()
					}}
				>
					Thử lại
				</button>
			</Alert>
		)
	}

	if (archived.data.length === 0) return null

	return (
		<section className="flex flex-col gap-3">
			<div>
				<Button
					variant="ghost"
					aria-expanded={open}
					aria-controls={listId}
					onClick={() => {
						setOpen((current) => !current)
					}}
				>
					Đề đã ẩn ({archived.data.length})
				</Button>
			</div>
			<ul
				id={listId}
				hidden={!open}
				className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white"
			>
				{archived.data.map((exam) => (
					<li key={exam.id}>
						<ArchivedExamItem exam={exam} />
					</li>
				))}
			</ul>
		</section>
	)
}
