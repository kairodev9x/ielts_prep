import { AddQuestionGroupForm } from '@/features/exams/components/AddQuestionGroupForm'
import { PassageEditor } from '@/features/exams/components/PassageEditor'
import { QuestionGroupEditor } from '@/features/exams/components/QuestionGroupEditor'
import { sectionLabel } from '@/features/exams/draftReview'
import { type Section } from '@/types/api/exams'

interface SectionPanelProps {
	versionId: number
	section: Section
	readOnly: boolean
	onlyNeedsReview: boolean
	/** Questions the draft can still take (ADR-0019). */
	remaining: number
}

/**
 * SPEC US-12 AC1: the passage on the left, its question groups on the right, then a way
 * to add one more group (AC7).
 */
export function SectionPanel({
	versionId,
	section,
	readOnly,
	onlyNeedsReview,
	remaining,
}: SectionPanelProps) {
	return (
		<div className="grid gap-6 lg:grid-cols-2">
			<div className="lg:sticky lg:top-6 lg:max-h-[calc(100dvh-3rem)] lg:self-start lg:overflow-y-auto">
				<PassageEditor versionId={versionId} section={section} readOnly={readOnly} />
			</div>
			<div className="flex flex-col gap-6">
				{section.groups.length === 0 && (
					<p className="text-sm text-slate-500">Passage này chưa có nhóm câu hỏi nào.</p>
				)}
				{section.groups.map((group) => (
					<QuestionGroupEditor
						key={group.id}
						versionId={versionId}
						group={group}
						readOnly={readOnly}
						onlyNeedsReview={onlyNeedsReview}
						remaining={remaining}
					/>
				))}
				{!readOnly && (
					<AddQuestionGroupForm
						sectionId={section.id}
						passageLabel={sectionLabel(section.position - 1)}
						remaining={remaining}
					/>
				)}
			</div>
		</div>
	)
}
