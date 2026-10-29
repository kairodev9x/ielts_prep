import { FIXED_CHOICES } from '@/shared/ielts/questionTypes'
import { isRecord } from '@/shared/lib/guards'
import {
	type ExamVersion,
	type Option,
	type Question,
	type QuestionGroup,
	type QuestionType,
	type Section,
} from '@/types/api/exams'

/** A full Reading test; publishing needs exactly this many (backend ExamVersion). */
export const REQUIRED_QUESTION_COUNT = 40

/** SPEC US-12 AC3: a question without an answer is flagged. */
export function questionNeedsReview(question: Question): boolean {
	return question.acceptedAnswers.length === 0
}

export function groupNeedsReview(group: QuestionGroup): boolean {
	return group.questions.some(questionNeedsReview)
}

export function allQuestions(version: ExamVersion): Question[] {
	return version.sections.flatMap((section) => section.groups.flatMap((group) => group.questions))
}

export interface EmptyGroup {
	passage: number
	group: number
}

export interface PublishCheck {
	questionCount: number
	questionsWithoutAnswer: number[]
	/** Positions of passages without questions (SPEC US-12 AC8). */
	emptyPassages: number[]
	emptyGroups: EmptyGroup[]
}

export function publishCheck(version: ExamVersion): PublishCheck {
	const questions = allQuestions(version)
	return {
		questionCount: questions.length,
		questionsWithoutAnswer: questions
			.filter(questionNeedsReview)
			.map((question) => question.number)
			.sort((a, b) => a - b),
		emptyPassages: version.sections
			.filter((section) => section.groups.every((group) => group.questions.length === 0))
			.map((section) => section.position),
		emptyGroups: version.sections.flatMap((section) =>
			section.groups
				.filter((group) => group.questions.length === 0)
				.map((group) => ({ passage: section.position, group: group.position })),
		),
	}
}

/** Questions that can still be added before the draft holds a full test (ADR-0019). */
export function remainingQuestions(version: ExamVersion): number {
	return Math.max(0, REQUIRED_QUESTION_COUNT - allQuestions(version).length)
}

/** SPEC US-12 AC5, AC8: everything that blocks publishing, in the learner's words. */
export function publishProblems(check: PublishCheck): string[] {
	const problems: string[] = []
	if (check.questionCount !== REQUIRED_QUESTION_COUNT) {
		problems.push(
			`Đề có ${String(check.questionCount)} câu, cần đúng ${String(REQUIRED_QUESTION_COUNT)} câu.`,
		)
	}
	if (check.questionsWithoutAnswer.length > 0) {
		problems.push(`Câu chưa có đáp án: ${check.questionsWithoutAnswer.join(', ')}.`)
	}
	if (check.emptyPassages.length > 0) {
		problems.push(
			`Passage chưa có câu hỏi nào: ${check.emptyPassages.map((position) => `Passage ${String(position)}`).join(', ')}.`,
		)
	}
	if (check.emptyGroups.length > 0) {
		problems.push(
			`Nhóm câu chưa có câu nào: ${check.emptyGroups.map((group) => `Passage ${String(group.passage)} – nhóm ${String(group.group)}`).join(', ')}.`,
		)
	}
	return problems
}

/** The server's list when it refuses to publish (it re-checks what the screen shows). */
export function readPublishCheck(details: Readonly<Record<string, unknown>>): PublishCheck | null {
	const { questionCount, questionsWithoutAnswer, emptyPassages, emptyGroups } = details
	if (typeof questionCount !== 'number' || !Array.isArray(questionsWithoutAnswer)) return null
	return {
		questionCount,
		questionsWithoutAnswer: numbers(questionsWithoutAnswer),
		emptyPassages: Array.isArray(emptyPassages) ? numbers(emptyPassages) : [],
		emptyGroups: Array.isArray(emptyGroups)
			? emptyGroups.flatMap((group: unknown) =>
					isRecord(group) &&
					typeof group['passage'] === 'number' &&
					typeof group['group'] === 'number'
						? [{ passage: group['passage'], group: group['group'] }]
						: [],
				)
			: [],
	}
}

function numbers(values: unknown[]): number[] {
	return values.filter((value): value is number => typeof value === 'number')
}

/**
 * The answers a question can take when they come from a closed list (TFNG, option
 * letters), or null when the answer is typed (completion, short answer).
 */
export function answerChoices(
	type: QuestionType,
	group: QuestionGroup,
	question: Question,
): string[] | null {
	const fixed = FIXED_CHOICES[type]
	if (fixed !== undefined) return [...fixed]

	const options: Option[] | null = question.options ?? group.options
	return options === null || options.length === 0 ? null : options.map((option) => option.label)
}

/** "Passage 2" — sections are listed in order. */
export function sectionLabel(index: number): string {
	return `Passage ${String(index + 1)}`
}

function mapSections(version: ExamVersion, update: (section: Section) => Section): ExamVersion {
	return { ...version, sections: version.sections.map(update) }
}

function mapGroups(
	version: ExamVersion,
	update: (group: QuestionGroup) => QuestionGroup,
): ExamVersion {
	return mapSections(version, (section) => ({ ...section, groups: section.groups.map(update) }))
}

/* The cached version after one block was saved: only that block changes. */

export function withSection(version: ExamVersion, saved: Section): ExamVersion {
	return mapSections(version, (section) => (section.id === saved.id ? saved : section))
}

export function withGroup(version: ExamVersion, saved: QuestionGroup): ExamVersion {
	return mapGroups(version, (group) => (group.id === saved.id ? saved : group))
}

export function withQuestion(version: ExamVersion, saved: Question): ExamVersion {
	return mapGroups(version, (group) =>
		group.questions.some((question) => question.id === saved.id)
			? {
					...group,
					questions: group.questions.map((question) =>
						question.id === saved.id ? saved : question,
					),
				}
			: group,
	)
}
