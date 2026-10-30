import { useCurrentLearner } from '@/features/auth/api/queries'
import { useExams } from '@/features/exams/api/queries'
import { ContinueAttempts } from '@/features/home/components/ContinueAttempts'
import { GettingStarted } from '@/features/home/components/GettingStarted'
import { ImportActivity } from '@/features/home/components/ImportActivity'
import { SuggestedPractice } from '@/features/home/components/SuggestedPractice'
import { TopWeaknesses } from '@/features/home/components/TopWeaknesses'
import { useImports } from '@/features/imports/api/queries'
import { isPausedAttemptState } from '@/features/practice/pausedAttempt'
import { useLocation } from 'react-router'
import { describeError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

/** S-00 Trang chủ (SPEC US-60): what to do next. */
export function HomePage() {
	const { data: learner } = useCurrentLearner()
	const paused = isPausedAttemptState(useLocation().state)
	const exams = useExams()
	const imports = useImports()
	const isNew = exams.data?.length === 0 && imports.data?.length === 0
	// Stay on the error until the learner retries: the sections below observe the same
	// queries, and mounting them would refetch, show the spinner and unmount them again.
	const failed = exams.isError ? exams.error : imports.isError ? imports.error : null

	return (
		<div className="flex flex-col gap-8">
			<title>Trang chủ · IELTS Prep</title>
			<header className="flex flex-wrap items-end justify-between gap-4">
				<div className="space-y-1">
					<h1 className="text-2xl font-semibold tracking-tight text-slate-900">
						Xin chào{learner ? `, ${learner.name}` : ''}
					</h1>
					<p className="text-sm text-slate-600">Việc nên làm tiếp theo của bạn.</p>
				</div>
				{!isNew && (
					<div className="flex flex-wrap gap-2">
						<ButtonLink variant="secondary" to="/exams">
							Đề của tôi
						</ButtonLink>
						<ButtonLink variant="secondary" to="/writing/new">
							Viết bài Writing
						</ButtonLink>
					</div>
				)}
			</header>

			{paused && (
				<Alert variant="success">
					Đã lưu bài làm. Bấm Tiếp tục ở mục bài đang làm khi bạn muốn làm tiếp.
				</Alert>
			)}

			{failed !== null ? (
				<ErrorState
					message={describeError(failed)}
					onRetry={() => {
						if (exams.isError) void exams.refetch()
						if (imports.isError) void imports.refetch()
					}}
				/>
			) : exams.isPending || imports.isPending ? (
				<Spinner size="lg" label="Đang tải…" className="mx-auto text-brand-600" />
			) : isNew ? (
				<GettingStarted />
			) : (
				<>
					<ContinueAttempts />
					<ImportActivity />
					<TopWeaknesses />
					<SuggestedPractice />
				</>
			)}
		</div>
	)
}
