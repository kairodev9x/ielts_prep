import { useArchivedExams, useExams } from '@/features/exams/api/queries'
import { type AttemptHistoryFilter } from '@/features/practice/attemptHistoryFilter'
import { SelectField } from '@/shared/ui/SelectField'
import { type AttemptMode } from '@/types/api/practice'

const ALL = ''

const MODE_OPTIONS = [
	{ value: ALL, label: 'Tất cả chế độ' },
	{ value: 'practice', label: 'Luyện tập' },
	{ value: 'test', label: 'Thi thử' },
] as const satisfies readonly { value: AttemptMode | typeof ALL; label: string }[]

interface AttemptHistoryFiltersProps {
	filter: AttemptHistoryFilter
	onChange: (filter: AttemptHistoryFilter) => void
}

/**
 * SPEC US-34 AC3: by exam and by mode. Archived exams can be picked too, since their
 * attempts stay in the history (AC5); until the lists load, only "every exam" shows.
 */
export function AttemptHistoryFilters({ filter, onChange }: AttemptHistoryFiltersProps) {
	const exams = useExams()
	const archived = useArchivedExams()
	const examOptions = [
		{ value: ALL, label: 'Tất cả đề' },
		...(exams.data ?? []).map((exam) => ({ value: String(exam.id), label: exam.title })),
		...(archived.data ?? []).map((exam) => ({
			value: String(exam.id),
			label: `${exam.title} (đã ẩn)`,
		})),
	]
	const examValue = filter.examId === null ? ALL : String(filter.examId)
	// A link may name an exam the lists do not hold (yet); keep it selectable.
	if (!examOptions.some((option) => option.value === examValue)) {
		examOptions.push({ value: examValue, label: `Đề #${examValue}` })
	}

	return (
		<div className="grid gap-4 sm:grid-cols-2">
			<SelectField
				label="Đề"
				name="examId"
				options={examOptions}
				value={examValue}
				onChange={(value) => {
					onChange({ ...filter, examId: value === ALL ? null : Number(value) })
				}}
			/>
			<SelectField
				label="Chế độ"
				name="mode"
				options={MODE_OPTIONS}
				value={filter.mode ?? ALL}
				onChange={(value) => {
					onChange({ ...filter, mode: value === ALL ? null : value })
				}}
			/>
		</div>
	)
}
