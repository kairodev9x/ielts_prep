import { useExams } from '@/features/exams/api/queries'
import { ExamLibraryItem } from '@/features/exams/components/ExamLibraryItem'
import { describeError } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { EmptyState } from '@/shared/ui/EmptyState'
import { ErrorState } from '@/shared/ui/ErrorState'
import { ListSkeleton } from '@/shared/ui/Skeleton'

/** S-20: only the learner's own exams (SPEC US-20 AC1). */
export function ExamLibrary() {
	const exams = useExams()

	if (exams.isPending) {
		return <ListSkeleton label="Đang tải danh sách đề…" />
	}

	if (exams.isError) {
		return (
			<ErrorState
				message={describeError(exams.error)}
				onRetry={() => {
					void exams.refetch()
				}}
			/>
		)
	}

	if (exams.data.length === 0) {
		return (
			<EmptyState
				title="Chưa có đề nào"
				description="Tải một đề Reading dạng PDF lên hoặc tự soạn đề, review bản nháp rồi publish để bắt đầu làm bài."
				action={
					<div className="flex flex-wrap justify-center gap-2">
						<ButtonLink to="/imports/new">Tải đề lên</ButtonLink>
						<ButtonLink variant="secondary" to="/exams/new">
							Soạn đề mới
						</ButtonLink>
					</div>
				}
			/>
		)
	}

	return (
		<ul className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white shadow-sm">
			{exams.data.map((exam) => (
				<li key={exam.id}>
					<ExamLibraryItem exam={exam} />
				</li>
			))}
		</ul>
	)
}
