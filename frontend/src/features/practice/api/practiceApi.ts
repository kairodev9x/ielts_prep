import {
	type AttemptHistoryFilter,
	historySearchParams,
} from '@/features/practice/attemptHistoryFilter'
import { apiRequest, unwrapData } from '@/shared/api/client'
import {
	readBoolean,
	readList,
	readNullable,
	readNumber,
	readOneOf,
	readRecord,
	readString,
} from '@/shared/api/parse'
import { readModule, readOptions, readQuestionType, readWordLimit } from '@/shared/ielts/readers'
import {
	type Attempt,
	type AttemptInProgress,
	type AttemptGroup,
	type AttemptHistoryItem,
	type AttemptHistoryPage,
	type AttemptMode,
	type AttemptQuestion,
	type AttemptResult,
	type AttemptSection,
	type QuestionResult,
	type QuestionTypeResult,
	type SavedAnswer,
	type SubmittedAttempt,
} from '@/types/api/practice'

export interface StartAttemptInput {
	examVersionId: number
	mode: AttemptMode
	/** The passage to practise; Practice mode only. */
	sectionId: number | null
}

/** A new attempt, or the one already in progress for the same choice (SPEC US-20 AC3). */
export async function startAttempt(input: StartAttemptInput): Promise<SubmittedAttempt> {
	return readSubmitted(
		unwrapData(await apiRequest('/api/attempts', { method: 'POST', body: input })),
		'data',
	)
}

export async function fetchAttemptsInProgress(): Promise<AttemptInProgress[]> {
	return readList(readInProgress)(unwrapData(await apiRequest('/api/attempts/in-progress')), 'data')
}

export async function fetchAttempt(id: number): Promise<Attempt> {
	return readAttempt(unwrapData(await apiRequest(`/api/attempts/${String(id)}`)), 'data')
}

export async function saveAnswer(
	attemptId: number,
	questionId: number,
	answer: string | null,
): Promise<SavedAnswer> {
	const body = await apiRequest(
		`/api/attempts/${String(attemptId)}/answers/${String(questionId)}`,
		{
			method: 'PUT',
			body: { answer },
		},
	)
	return readSavedAnswer(unwrapData(body), 'data')
}

export async function submitAttempt(id: number): Promise<SubmittedAttempt> {
	const body = await apiRequest(`/api/attempts/${String(id)}/submit`, { method: 'POST' })
	return readSubmitted(unwrapData(body), 'data')
}

export async function fetchAttemptResult(id: number): Promise<AttemptResult> {
	return readResult(unwrapData(await apiRequest(`/api/attempts/${String(id)}/result`)), 'data')
}

/** SPEC US-34: one page of scored attempts, latest first. */
export async function fetchAttemptHistory(
	filter: AttemptHistoryFilter,
	page: number,
): Promise<AttemptHistoryPage> {
	const params = historySearchParams(filter)
	if (page > 1) params.set('page', String(page))
	const search = params.toString()
	const body = await apiRequest(search === '' ? '/api/attempts' : `/api/attempts?${search}`)
	return readHistoryPage(unwrapData(body), 'data')
}

const readMode = readOneOf<AttemptMode>(['practice', 'test'])
const readStatus = readOneOf(['in_progress', 'submitted', 'scored'] as const)

function readSubmitted(value: unknown, path: string): SubmittedAttempt {
	const attempt = readRecord(value, path)
	return {
		id: readNumber(attempt['id'], `${path}.id`),
		status: readStatus(attempt['status'], `${path}.status`),
		rawScore: readNullable(readNumber)(attempt['rawScore'], `${path}.rawScore`),
		questionCount: readNullable(readNumber)(attempt['questionCount'], `${path}.questionCount`),
		band: readNullable(readNumber)(attempt['band'], `${path}.band`),
	}
}

function readInProgress(value: unknown, path: string): AttemptInProgress {
	const attempt = readRecord(value, path)
	return {
		id: readNumber(attempt['id'], `${path}.id`),
		examTitle: readString(attempt['examTitle'], `${path}.examTitle`),
		mode: readMode(attempt['mode'], `${path}.mode`),
		sectionPosition: readNullable(readNumber)(
			attempt['sectionPosition'],
			`${path}.sectionPosition`,
		),
		answeredCount: readNumber(attempt['answeredCount'], `${path}.answeredCount`),
		questionCount: readNumber(attempt['questionCount'], `${path}.questionCount`),
		startedAt: readString(attempt['startedAt'], `${path}.startedAt`),
		deadline: readNullable(readString)(attempt['deadline'], `${path}.deadline`),
	}
}

function readSavedAnswer(value: unknown, path: string): SavedAnswer {
	const answer = readRecord(value, path)
	return {
		questionId: readNumber(answer['questionId'], `${path}.questionId`),
		answer: readNullable(readString)(answer['answer'], `${path}.answer`),
		savedAt: readString(answer['savedAt'], `${path}.savedAt`),
	}
}

function readQuestion(value: unknown, path: string): AttemptQuestion {
	const question = readRecord(value, path)
	return {
		id: readNumber(question['id'], `${path}.id`),
		number: readNumber(question['number'], `${path}.number`),
		prompt: readNullable(readString)(question['prompt'], `${path}.prompt`),
		options: readOptions(question['options'], `${path}.options`),
	}
}

function readGroup(value: unknown, path: string): AttemptGroup {
	const group = readRecord(value, path)
	return {
		id: readNumber(group['id'], `${path}.id`),
		questionType: readQuestionType(group['questionType'], `${path}.questionType`),
		instruction: readString(group['instruction'], `${path}.instruction`),
		options: readOptions(group['options'], `${path}.options`),
		wordLimit: readNullable(readWordLimit)(group['wordLimit'], `${path}.wordLimit`),
		questions: readList(readQuestion)(group['questions'], `${path}.questions`),
	}
}

function readSection(value: unknown, path: string): AttemptSection {
	const section = readRecord(value, path)
	return {
		id: readNumber(section['id'], `${path}.id`),
		position: readNumber(section['position'], `${path}.position`),
		title: readNullable(readString)(section['title'], `${path}.title`),
		passage: readNullable(readString)(section['passage'], `${path}.passage`),
		groups: readList(readGroup)(section['groups'], `${path}.groups`),
	}
}

function readAttempt(value: unknown, path: string): Attempt {
	const attempt = readRecord(value, path)
	return {
		id: readNumber(attempt['id'], `${path}.id`),
		examVersionId: readNumber(attempt['examVersionId'], `${path}.examVersionId`),
		examTitle: readString(attempt['examTitle'], `${path}.examTitle`),
		module: readModule(attempt['module'], `${path}.module`),
		mode: readMode(attempt['mode'], `${path}.mode`),
		status: readStatus(attempt['status'], `${path}.status`),
		startedAt: readString(attempt['startedAt'], `${path}.startedAt`),
		deadline: readNullable(readString)(attempt['deadline'], `${path}.deadline`),
		sections: readList(readSection)(attempt['sections'], `${path}.sections`),
		answers: readList(readSavedAnswer)(attempt['answers'], `${path}.answers`),
	}
}

function readQuestionResult(value: unknown, path: string): QuestionResult {
	const result = readRecord(value, path)
	return {
		questionId: readNumber(result['questionId'], `${path}.questionId`),
		number: readNumber(result['number'], `${path}.number`),
		sectionId: readNumber(result['sectionId'], `${path}.sectionId`),
		questionType: readQuestionType(result['questionType'], `${path}.questionType`),
		prompt: readNullable(readString)(result['prompt'], `${path}.prompt`),
		answer: readNullable(readString)(result['answer'], `${path}.answer`),
		isCorrect: readBoolean(result['isCorrect'], `${path}.isCorrect`),
		acceptedAnswers: readList(readString)(result['acceptedAnswers'], `${path}.acceptedAnswers`),
	}
}

function readTypeResult(value: unknown, path: string): QuestionTypeResult {
	const result = readRecord(value, path)
	return {
		questionType: readQuestionType(result['questionType'], `${path}.questionType`),
		correct: readNumber(result['correct'], `${path}.correct`),
		total: readNumber(result['total'], `${path}.total`),
	}
}

function readResult(value: unknown, path: string): AttemptResult {
	const result = readRecord(value, path)
	return {
		id: readNumber(result['id'], `${path}.id`),
		examVersionId: readNumber(result['examVersionId'], `${path}.examVersionId`),
		examTitle: readString(result['examTitle'], `${path}.examTitle`),
		module: readModule(result['module'], `${path}.module`),
		mode: readMode(result['mode'], `${path}.mode`),
		rawScore: readNumber(result['rawScore'], `${path}.rawScore`),
		questionCount: readNumber(result['questionCount'], `${path}.questionCount`),
		band: readNullable(readNumber)(result['band'], `${path}.band`),
		submittedAt: readString(result['submittedAt'], `${path}.submittedAt`),
		questions: readList(readQuestionResult)(result['questions'], `${path}.questions`),
		byQuestionType: readList(readTypeResult)(result['byQuestionType'], `${path}.byQuestionType`),
	}
}

function readHistoryPage(value: unknown, path: string): AttemptHistoryPage {
	const page = readRecord(value, path)
	return {
		attempts: readList(readHistoryItem)(page['attempts'], `${path}.attempts`),
		nextPage: readNullable(readNumber)(page['nextPage'], `${path}.nextPage`),
	}
}

function readHistoryItem(value: unknown, path: string): AttemptHistoryItem {
	const item = readRecord(value, path)
	return {
		id: readNumber(item['id'], `${path}.id`),
		examId: readNumber(item['examId'], `${path}.examId`),
		examTitle: readString(item['examTitle'], `${path}.examTitle`),
		mode: readMode(item['mode'], `${path}.mode`),
		sectionPosition: readNullable(readNumber)(item['sectionPosition'], `${path}.sectionPosition`),
		sectionTitle: readNullable(readString)(item['sectionTitle'], `${path}.sectionTitle`),
		rawScore: readNumber(item['rawScore'], `${path}.rawScore`),
		questionCount: readNumber(item['questionCount'], `${path}.questionCount`),
		band: readNullable(readNumber)(item['band'], `${path}.band`),
		submittedAt: readString(item['submittedAt'], `${path}.submittedAt`),
	}
}
