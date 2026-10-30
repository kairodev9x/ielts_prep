import { type FormErrors } from '@/shared/hooks/useFormState'
import { type Module } from '@/types/api/exams'

export const TITLE_MAX_LENGTH = 255

export interface BlankExamValues {
	title: string
	module: Module
}

/** SPEC US-13 AC1: a title is required and fits the server's limit. */
export function validateBlankExam(values: BlankExamValues): FormErrors<BlankExamValues> {
	const title = examTitleError(values.title)
	return title === undefined ? {} : { title }
}

/** The title rule, shared with renaming (SPEC US-21 AC1). */
export function examTitleError(value: string): string | undefined {
	const title = value.trim()
	if (title === '') return 'Vui lòng nhập tên đề.'
	if (title.length > TITLE_MAX_LENGTH) return `Tên đề tối đa ${String(TITLE_MAX_LENGTH)} ký tự.`
	return undefined
}
