import { Link } from 'react-router'
import { formatDateTime } from '@/shared/lib/format'
import { Badge } from '@/shared/ui/Badge'
import { type AttemptHistoryItem as Item } from '@/types/api/practice'

function modeLabel(attempt: Item): string {
	if (attempt.mode === 'test') return 'Thi thử'
	const passage =
		attempt.sectionPosition === null ? '' : ` · Passage ${String(attempt.sectionPosition)}`
	const title = attempt.sectionTitle === null ? '' : `: ${attempt.sectionTitle}`
	return `Luyện tập${passage}${title}`
}

/** One row of S-32 (SPEC US-34 AC1–AC2), opening the result of that attempt. */
export function AttemptHistoryItem({ attempt }: { attempt: Item }) {
	return (
		<Link
			to={`/attempts/${String(attempt.id)}/result`}
			className="flex flex-wrap items-center justify-between gap-4 p-5 hover:bg-slate-50"
		>
			<div className="min-w-0 flex-1 space-y-1">
				<p className="truncate text-sm font-semibold text-slate-900">{attempt.examTitle}</p>
				<p className="flex flex-wrap items-center gap-2 text-xs text-slate-500">
					<Badge tone={attempt.mode === 'test' ? 'info' : 'neutral'}>{modeLabel(attempt)}</Badge>
					<time dateTime={attempt.submittedAt}>{formatDateTime(attempt.submittedAt)}</time>
				</p>
			</div>
			<div className="text-right">
				<p className="text-lg font-semibold text-slate-900">
					<span className="sr-only">Điểm </span>
					{attempt.rawScore}/{attempt.questionCount}
				</p>
				{attempt.band !== null && (
					<p className="text-sm text-slate-600">Band {attempt.band.toFixed(1)}</p>
				)}
			</div>
		</Link>
	)
}
