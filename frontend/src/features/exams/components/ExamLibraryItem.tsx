import { useState } from 'react'
import { useNavigate } from 'react-router'
import { ArchiveExamButton } from '@/features/exams/components/ArchiveExamButton'
import { PassagePicker } from '@/features/exams/components/PassagePicker'
import { RenameExamForm } from '@/features/exams/components/RenameExamForm'
import { useStartAttempt } from '@/features/practice/api/queries'
import { historyPath } from '@/features/practice/attemptHistoryFilter'
import { type StartAttemptInput } from '@/features/practice/api/practiceApi'
import { describeError } from '@/shared/api/errors'
import { MODULE_LABELS } from '@/shared/ielts/modules'
import { Alert } from '@/shared/ui/Alert'
import { Badge } from '@/shared/ui/Badge'
import { Button } from '@/shared/ui/Button'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { TextLink } from '@/shared/ui/TextLink'
import { type ExamSummary } from '@/types/api/exams'

/**
 * One exam of S-20 (SPEC US-20): what the learner has done with it (AC1), then review a
 * draft, or continue, practise, sit or read a published one (AC2, AC3, US-23); see its
 * attempts (US-23); rename or archive it (US-21, US-22).
 */
export function ExamLibraryItem({ exam }: { exam: ExamSummary }) {
	const navigate = useNavigate()
	const start = useStartAttempt()
	const [picking, setPicking] = useState(false)
	const [renaming, setRenaming] = useState(false)
	const titleId = `exam-${String(exam.id)}-title`
	const publishedId = exam.publishedVersionId

	function begin(input: StartAttemptInput) {
		// Starting again continues the attempt already in progress (SPEC US-20 AC3).
		start.mutate(input, {
			onSuccess: (attempt) => {
				void navigate(`/attempts/${String(attempt.id)}`)
			},
		})
	}

	return (
		<article aria-labelledby={titleId} className="flex flex-col gap-4 p-5 sm:p-6">
			<div className="flex flex-wrap items-start justify-between gap-3">
				<div className="space-y-1">
					<h2 id={titleId} className="text-base font-semibold text-slate-900">
						{exam.title}
					</h2>
					<p className="text-sm text-slate-600">{MODULE_LABELS[exam.module]} · Reading</p>
					<p className="text-sm text-slate-600">
						{exam.attemptCount === 0
							? 'Chưa làm lần nào'
							: `Đã làm ${String(exam.attemptCount)} lần`}
						{exam.lastBand !== null && ` · Band gần nhất ${exam.lastBand.toFixed(1)}`}
						{exam.attemptCount > 0 && (
							<>
								{' · '}
								<TextLink to={historyPath({ examId: exam.id, mode: null })}>
									Xem các lần làm
								</TextLink>
							</>
						)}
					</p>
				</div>
				<div className="flex gap-2">
					{publishedId !== null && <Badge tone="success">Đã publish</Badge>}
					{exam.draftVersionId !== null && <Badge>Bản nháp</Badge>}
				</div>
			</div>

			{renaming && (
				<RenameExamForm
					examId={exam.id}
					title={exam.title}
					onDone={() => {
						setRenaming(false)
					}}
				/>
			)}

			<div className="flex flex-wrap gap-2">
				{exam.draftVersionId !== null && (
					<ButtonLink
						variant="secondary"
						to={`/exam-versions/${String(exam.draftVersionId)}/review`}
					>
						Review
					</ButtonLink>
				)}
				{publishedId !== null && (
					<>
						{exam.inProgressAttemptId !== null && (
							<ButtonLink to={`/attempts/${String(exam.inProgressAttemptId)}`}>Tiếp tục</ButtonLink>
						)}
						<Button
							variant="secondary"
							aria-expanded={picking}
							onClick={() => {
								setPicking((open) => !open)
							}}
						>
							Luyện tập
						</Button>
						<Button
							isLoading={start.isPending && start.variables.mode === 'test'}
							disabled={start.isPending}
							onClick={() => {
								begin({ examVersionId: publishedId, mode: 'test', sectionId: null })
							}}
						>
							Thi thử 60 phút
						</Button>
						{/* SPEC US-23 AC1: read-only, with "Tạo phiên bản mới" to edit it. */}
						<ButtonLink variant="secondary" to={`/exam-versions/${String(publishedId)}/review`}>
							Xem đề
						</ButtonLink>
					</>
				)}
				<div className="ml-auto flex gap-1">
					<Button
						variant="ghost"
						size="sm"
						aria-label={`Đổi tên đề ${exam.title}`}
						aria-expanded={renaming}
						onClick={() => {
							setRenaming((open) => !open)
						}}
					>
						Đổi tên
					</Button>
					<ArchiveExamButton examId={exam.id} title={exam.title} />
				</div>
			</div>

			{picking && publishedId !== null && (
				<PassagePicker
					versionId={publishedId}
					isStarting={start.isPending}
					onPick={(sectionId) => {
						begin({ examVersionId: publishedId, mode: 'practice', sectionId })
					}}
				/>
			)}

			{start.isError && <Alert variant="error">{describeError(start.error)}</Alert>}
		</article>
	)
}
