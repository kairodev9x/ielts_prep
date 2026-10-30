import { apiRequest, unwrapData } from '@/shared/api/client'
import { ApiError } from '@/shared/api/errors'
import { isRecord } from '@/shared/lib/guards'
import {
	type ImportFailure,
	type ImportJob,
	type ImportStatus,
	type Module,
	type PageRange,
} from '@/types/api/imports'

export interface StartImportInput {
	file: File
	title: string
	module: Module
	questionPages: PageRange
	answerPages: PageRange | null
}

export async function fetchImports(): Promise<ImportJob[]> {
	const data = unwrapData(await apiRequest('/api/imports'))
	if (!Array.isArray(data)) {
		throw new ApiError(200, 'Unexpected import list payload.', data)
	}
	return data.map(parseImportJob)
}

/** Multipart upload (SPEC US-10); the server answers 201 with the queued import. */
export async function startImport(input: StartImportInput): Promise<ImportJob> {
	const form = new FormData()
	form.append('file', input.file)
	form.append('title', input.title)
	form.append('module', input.module)
	appendPageRange(form, 'questionPages', input.questionPages)
	if (input.answerPages !== null) {
		appendPageRange(form, 'answerPages', input.answerPages)
	}

	return parseImportJob(
		unwrapData(await apiRequest('/api/imports', { method: 'POST', body: form })),
	)
}

export async function retryImport(id: number): Promise<ImportJob> {
	return parseImportJob(
		unwrapData(await apiRequest(`/api/imports/${String(id)}/retry`, { method: 'POST' })),
	)
}

/** SPEC US-11 AC5: a failed import and its PDF; 204. */
export async function deleteImport(id: number): Promise<void> {
	await apiRequest(`/api/imports/${String(id)}`, { method: 'DELETE' })
}

function appendPageRange(form: FormData, key: string, range: PageRange) {
	form.append(`${key}[from]`, String(range.from))
	form.append(`${key}[to]`, String(range.to))
}

const STATUSES: readonly ImportStatus[] = ['uploaded', 'extracting', 'succeeded', 'failed']
const FAILURES: readonly ImportFailure[] = [
	'invalid_ai_response',
	'invalid_draft',
	'unreadable_pdf',
	'extraction_error',
]
const MODULES: readonly Module[] = ['academic', 'general_training']

function parseImportJob(data: unknown): ImportJob {
	if (!isRecord(data)) {
		throw new ApiError(200, 'Unexpected import payload.', data)
	}

	const {
		id,
		title,
		module,
		status,
		fileName,
		questionPages,
		answerPages,
		failureCode,
		examVersionId,
		inputTokens,
		outputTokens,
		createdAt,
	} = data
	const questionRange = parsePageRange(questionPages)

	if (
		typeof id === 'number' &&
		typeof title === 'string' &&
		isOneOf(MODULES, module) &&
		isOneOf(STATUSES, status) &&
		isNullable(fileName, isString) &&
		questionRange !== null &&
		(answerPages === null || parsePageRange(answerPages) !== null) &&
		(failureCode === null || isOneOf(FAILURES, failureCode)) &&
		isNullable(examVersionId, isNumber) &&
		isNullable(inputTokens, isNumber) &&
		isNullable(outputTokens, isNumber) &&
		typeof createdAt === 'string'
	) {
		return {
			id,
			title,
			module,
			status,
			fileName,
			questionPages: questionRange,
			answerPages: answerPages === null ? null : parsePageRange(answerPages),
			failureCode,
			examVersionId,
			inputTokens,
			outputTokens,
			createdAt,
		}
	}
	throw new ApiError(200, 'Unexpected import payload.', data)
}

function parsePageRange(value: unknown): PageRange | null {
	return isRecord(value) && isNumber(value['from']) && isNumber(value['to'])
		? { from: value['from'], to: value['to'] }
		: null
}

function isOneOf<T extends string>(allowed: readonly T[], value: unknown): value is T {
	return allowed.some((item) => item === value)
}

function isString(value: unknown): value is string {
	return typeof value === 'string'
}

function isNumber(value: unknown): value is number {
	return typeof value === 'number'
}

function isNullable<T>(value: unknown, guard: (value: unknown) => value is T): value is T | null {
	return value === null || guard(value)
}
