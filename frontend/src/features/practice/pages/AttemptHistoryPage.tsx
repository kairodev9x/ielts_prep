import { useSearchParams } from 'react-router'
import {
	type AttemptHistoryFilter,
	historySearchParams,
	readHistoryFilter,
} from '@/features/practice/attemptHistoryFilter'
import { AttemptHistoryFilters } from '@/features/practice/components/AttemptHistoryFilters'
import { AttemptHistoryList } from '@/features/practice/components/AttemptHistoryList'

/** S-32 Lịch sử làm bài (SPEC US-34); the filters live in the URL (AC3). */
export function AttemptHistoryPage() {
	const [searchParams, setSearchParams] = useSearchParams()
	const filter = readHistoryFilter(searchParams)

	function applyFilter(next: AttemptHistoryFilter) {
		setSearchParams(historySearchParams(next))
	}

	return (
		<div className="flex flex-col gap-6">
			<title>Lịch sử làm bài · IELTS Prep</title>
			<header className="space-y-1">
				<h1 className="text-2xl font-semibold tracking-tight text-slate-900">Lịch sử làm bài</h1>
				<p className="text-sm text-slate-600">
					Các bài Reading đã nộp, mới nhất trước. Chọn một bài để xem lại từng câu.
				</p>
			</header>
			<AttemptHistoryFilters filter={filter} onChange={applyFilter} />
			<AttemptHistoryList
				filter={filter}
				onClearFilter={() => {
					applyFilter({ examId: null, mode: null })
				}}
			/>
		</div>
	)
}
