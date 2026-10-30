import { apiRequest, unwrapData } from '@/shared/api/client'
import {
	readList,
	readNullable,
	readNumber,
	readOneOf,
	readRecord,
	readString,
} from '@/shared/api/parse'
import { readModule, readOptions, readQuestionType, readWordLimit } from '@/shared/ielts/readers'
import {
	type ExamSummary,
	type ExamVersion,
	type Module,
	type Option,
	type Question,
	type QuestionGroup,
	type QuestionType,
	type Section,
} from '@/types/api/exams'

export interface PassageInput {
	title: string | null
	passage: string | null
}

export interface QuestionGroupInput {
	questionType: QuestionType
	instruction: string
	options: Option[] | null
}

export interface QuestionInput {
	prompt: string | null
	options: Option[] | null
	/** Empty clears the answer. */
	acceptedAnswers: string[]
}

export interface BlankExamInput {
	title: string
	module: Module
}

/** SPEC US-12 AC7: blank questions are created with the group. */
export interface NewQuestionGroupInput {
	questionType: QuestionType
	instruction: string
	questionCount: number
}

/** The library, or its archived exams (SPEC US-22 AC2). */
export async function fetchExams(archived = false): Promise<ExamSummary[]> {
	const path = archived ? '/api/exams?archived=1' : '/api/exams'
	return readList(readExamSummary)(unwrapData(await apiRequest(path)), 'data')
}

/** SPEC US-21, US-22: each answers 204; the lists are read again. */
export async function renameExam(examId: number, title: string): Promise<void> {
	await apiRequest(`/api/exams/${String(examId)}`, { method: 'PUT', body: { title } })
}

export async function archiveExam(examId: number): Promise<void> {
	await apiRequest(`/api/exams/${String(examId)}/archive`, { method: 'POST' })
}

export async function restoreExam(examId: number): Promise<void> {
	await apiRequest(`/api/exams/${String(examId)}/restore`, { method: 'POST' })
}

export async function fetchExamVersion(id: number): Promise<ExamVersion> {
	return readExamVersion(unwrapData(await apiRequest(`/api/exam-versions/${String(id)}`)), 'data')
}

export async function revisePassage(sectionId: number, input: PassageInput): Promise<Section> {
	const body = await apiRequest(`/api/sections/${String(sectionId)}`, {
		method: 'PUT',
		body: input,
	})
	return readSection(unwrapData(body), 'data')
}

export async function reviseQuestionGroup(
	groupId: number,
	input: QuestionGroupInput,
): Promise<QuestionGroup> {
	const body = await apiRequest(`/api/question-groups/${String(groupId)}`, {
		method: 'PUT',
		body: input,
	})
	return readQuestionGroup(unwrapData(body), 'data')
}

export async function reviseQuestion(questionId: number, input: QuestionInput): Promise<Question> {
	const body = await apiRequest(`/api/questions/${String(questionId)}`, {
		method: 'PUT',
		body: input,
	})
	return readQuestion(unwrapData(body), 'data')
}

export async function publishExamVersion(id: number): Promise<ExamVersion> {
	const body = await apiRequest(`/api/exam-versions/${String(id)}/publish`, { method: 'POST' })
	return readExamVersion(unwrapData(body), 'data')
}

/** The new draft, or the draft the exam already has (SPEC US-12 AC6). */
export async function createNewVersion(id: number): Promise<ExamVersion> {
	const body = await apiRequest(`/api/exam-versions/${String(id)}/new-version`, { method: 'POST' })
	return readExamVersion(unwrapData(body), 'data')
}

/* Structure changes renumber the questions after them, so each answers with the whole draft. */

export async function addQuestionGroup(
	sectionId: number,
	input: NewQuestionGroupInput,
): Promise<ExamVersion> {
	const body = await apiRequest(`/api/sections/${String(sectionId)}/question-groups`, {
		method: 'POST',
		body: input,
	})
	return readExamVersion(unwrapData(body), 'data')
}

export async function addQuestion(groupId: number): Promise<ExamVersion> {
	const body = await apiRequest(`/api/question-groups/${String(groupId)}/questions`, {
		method: 'POST',
	})
	return readExamVersion(unwrapData(body), 'data')
}

export async function removeQuestionGroup(groupId: number): Promise<ExamVersion> {
	const body = await apiRequest(`/api/question-groups/${String(groupId)}`, { method: 'DELETE' })
	return readExamVersion(unwrapData(body), 'data')
}

export async function removeQuestion(questionId: number): Promise<ExamVersion> {
	const body = await apiRequest(`/api/questions/${String(questionId)}`, { method: 'DELETE' })
	return readExamVersion(unwrapData(body), 'data')
}

/** SPEC US-13: a Reading draft with three empty passages, to write by hand. */
export async function startBlankExam(input: BlankExamInput): Promise<ExamVersion> {
	const body = await apiRequest('/api/exams', { method: 'POST', body: input })
	return readExamVersion(unwrapData(body), 'data')
}

function readExamSummary(value: unknown, path: string): ExamSummary {
	const exam = readRecord(value, path)
	return {
		id: readNumber(exam['id'], `${path}.id`),
		title: readString(exam['title'], `${path}.title`),
		module: readModule(exam['module'], `${path}.module`),
		skill: readOneOf(['reading', 'listening', 'writing', 'speaking'] as const)(
			exam['skill'],
			`${path}.skill`,
		),
		publishedVersionId: readNullable(readNumber)(
			exam['publishedVersionId'],
			`${path}.publishedVersionId`,
		),
		draftVersionId: readNullable(readNumber)(exam['draftVersionId'], `${path}.draftVersionId`),
		attemptCount: readNumber(exam['attemptCount'], `${path}.attemptCount`),
		lastBand: readNullable(readNumber)(exam['lastBand'], `${path}.lastBand`),
		inProgressAttemptId: readNullable(readNumber)(
			exam['inProgressAttemptId'],
			`${path}.inProgressAttemptId`,
		),
	}
}

function readQuestion(value: unknown, path: string): Question {
	const question = readRecord(value, path)
	return {
		id: readNumber(question['id'], `${path}.id`),
		number: readNumber(question['number'], `${path}.number`),
		prompt: readNullable(readString)(question['prompt'], `${path}.prompt`),
		options: readOptions(question['options'], `${path}.options`),
		acceptedAnswers: readList(readString)(question['acceptedAnswers'], `${path}.acceptedAnswers`),
	}
}

function readQuestionGroup(value: unknown, path: string): QuestionGroup {
	const group = readRecord(value, path)
	return {
		id: readNumber(group['id'], `${path}.id`),
		position: readNumber(group['position'], `${path}.position`),
		questionType: readQuestionType(group['questionType'], `${path}.questionType`),
		instruction: readString(group['instruction'], `${path}.instruction`),
		options: readOptions(group['options'], `${path}.options`),
		wordLimit: readNullable(readWordLimit)(group['wordLimit'], `${path}.wordLimit`),
		questions: readList(readQuestion)(group['questions'], `${path}.questions`),
	}
}

function readSection(value: unknown, path: string): Section {
	const section = readRecord(value, path)
	return {
		id: readNumber(section['id'], `${path}.id`),
		position: readNumber(section['position'], `${path}.position`),
		title: readNullable(readString)(section['title'], `${path}.title`),
		passage: readNullable(readString)(section['passage'], `${path}.passage`),
		groups: readList(readQuestionGroup)(section['groups'], `${path}.groups`),
	}
}

function readExamVersion(value: unknown, path: string): ExamVersion {
	const version = readRecord(value, path)
	return {
		id: readNumber(version['id'], `${path}.id`),
		examId: readNumber(version['examId'], `${path}.examId`),
		number: readNumber(version['number'], `${path}.number`),
		state: readOneOf(['draft', 'published'] as const)(version['state'], `${path}.state`),
		publishedAt: readNullable(readString)(version['publishedAt'], `${path}.publishedAt`),
		title: readString(version['title'], `${path}.title`),
		module: readModule(version['module'], `${path}.module`),
		skill: readOneOf(['reading', 'listening', 'writing', 'speaking'] as const)(
			version['skill'],
			`${path}.skill`,
		),
		sections: readList(readSection)(version['sections'], `${path}.sections`),
	}
}
