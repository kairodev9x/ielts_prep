import { useAttemptHistory } from '@/features/practice/api/queries'
import { type AttemptHistoryFilter, isFiltered } from '@/features/practice/attemptHistoryFilter'
import { AttemptHistoryItem } from '@/features/practice/components/AttemptHistoryItem'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { EmptyState } from '@/shared/ui/EmptyState'
import { ErrorState } from '@/shared/ui/ErrorState'
import { ListSkeleton } from '@/shared/ui/Skeleton'

interface AttemptHistoryListProps {
	filter: AttemptHistoryFilter
	onClearFilter: () => void
}

/** S-32 (SPEC US-34): scored attempts, latest first, 20 at a time (AC4). */
export function AttemptHistoryList({ filter, onClearFilter }: AttemptHistoryListProps) {
	const history = useAttemptHistory(filter)

	if (history.isPending) {
		return <ListSkeleton label="Đang tải lịch sử làm bài…" />
	}

	// Only a failed first load replaces the list; a failed "Xem thêm" keeps what is shown.
	if (history.isLoadingError) {
		return (
			<ErrorState
				message={describeError(history.error)}
				onRetry={() => {
					void history.refetch()
				}}
			/>
		)
	}

	const attempts = history.data.pages.flatMap((page) => page.attempts)

	if (attempts.length === 0) {
		return isFiltered(filter) ? (
			<EmptyState
				title="Không có lần làm nào khớp bộ lọc"
				description="Thử chọn đề hoặc chế độ khác."
				action={
					<Button variant="secondary" onClick={onClearFilter}>
						Xoá bộ lọc
					</Button>
				}
			/>
		) : (
			<EmptyState
				title="Chưa có bài nào đã nộp"
				description="Bài Luyện tập và Thi thử đã nộp sẽ hiện ở đây cùng điểm và band."
				action={<ButtonLink to="/exams">Chọn đề để làm</ButtonLink>}
			/>
		)
	}

	return (
		<div className="flex flex-col gap-4">
			<ul
				aria-label="Các lần làm bài"
				className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white shadow-sm"
			>
				{attempts.map((attempt) => (
					<li key={attempt.id}>
						<AttemptHistoryItem attempt={attempt} />
					</li>
				))}
			</ul>
			{history.isFetchNextPageError && (
				<Alert variant="error">{describeError(history.error)}</Alert>
			)}
			{history.hasNextPage && (
				<div className="flex justify-center">
					<Button
						variant="secondary"
						isLoading={history.isFetchingNextPage}
						onClick={() => {
							void history.fetchNextPage()
						}}
					>
						Xem thêm
					</Button>
				</div>
			)}
		</div>
	)
}
