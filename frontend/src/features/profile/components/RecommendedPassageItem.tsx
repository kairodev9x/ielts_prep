import { useId } from 'react'
import { useNavigate } from 'react-router'
import { useStartAttempt } from '@/features/practice/api/queries'
import { describeError } from '@/shared/api/errors'
import { formatDate } from '@/shared/lib/format'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { type RecommendedPassage } from '@/types/api/stats'

/**
 * SPEC US-51 AC3: one passage to practise, started in Practice mode on the spot. Starting
 * again continues the exam's attempt in progress, as in the library.
 */
export function RecommendedPassageItem({ passage }: { passage: RecommendedPassage }) {
	const navigate = useNavigate()
	const start = useStartAttempt()
	const labelId = useId()
	const lastPractised =
		passage.lastPractisedAt === null
			? 'Chưa làm'
			: `Làm gần nhất ${formatDate(passage.lastPractisedAt)}`

	return (
		<li className="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-4">
			<div className="flex flex-wrap items-center justify-between gap-3">
				<div id={labelId} className="min-w-0 space-y-0.5">
					<p className="font-medium text-slate-900">{passage.examTitle}</p>
					<p className="text-sm text-slate-600">
						Passage {passage.position}
						{passage.title !== null && ` · ${passage.title}`}
					</p>
					<p className="text-sm text-slate-600">
						{passage.questionCount} câu dạng này · {lastPractised}
					</p>
				</div>
				<Button
					variant="secondary"
					size="sm"
					aria-describedby={labelId}
					isLoading={start.isPending}
					onClick={() => {
						start.mutate(
							{
								examVersionId: passage.examVersionId,
								mode: 'practice',
								sectionId: passage.sectionId,
							},
							{
								onSuccess: (attempt) => {
									void navigate(`/attempts/${String(attempt.id)}`)
								},
							},
						)
					}}
				>
					Luyện passage này
				</Button>
			</div>
			{start.isError && <Alert variant="error">{describeError(start.error)}</Alert>}
		</li>
	)
}
