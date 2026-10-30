import { useState } from 'react'
import { useArchiveExam } from '@/features/exams/api/queries'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'

interface ArchiveExamButtonProps {
	examId: number
	title: string
}

/** SPEC US-22 AC1: asks first, and says that nothing is lost. */
export function ArchiveExamButton({ examId, title }: ArchiveExamButtonProps) {
	const archive = useArchiveExam(examId)
	const [open, setOpen] = useState(false)

	return (
		<>
			<Button
				variant="ghost"
				size="sm"
				aria-label={`Ẩn đề ${title}`}
				onClick={() => {
					archive.reset()
					setOpen(true)
				}}
			>
				Ẩn đề
			</Button>
			<ConfirmDialog
				open={open}
				title="Ẩn đề này?"
				confirmLabel="Ẩn đề"
				isConfirming={archive.isPending}
				onConfirm={() => {
					archive.mutate(undefined, {
						onSuccess: () => {
							setOpen(false)
						},
					})
				}}
				onCancel={() => {
					setOpen(false)
				}}
			>
				<p>
					“{title}” sẽ rời thư viện và không còn trong gợi ý luyện tập. Lịch sử làm bài, band và
					thống kê vẫn giữ nguyên; bạn có thể hiện lại đề trong mục Đề đã ẩn.
				</p>
				{archive.isError && (
					<Alert variant="error" className="mt-3">
						{describeError(archive.error)}
					</Alert>
				)}
			</ConfirmDialog>
		</>
	)
}
