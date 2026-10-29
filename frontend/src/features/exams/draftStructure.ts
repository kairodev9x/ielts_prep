import { type FormErrors } from '@/shared/hooks/useFormState'
import { type QuestionType } from '@/types/api/exams'

/** SPEC US-12 AC7: what the learner types to add a group of blank questions. */
export interface NewGroupValues {
	questionType: QuestionType
	instruction: string
	/** As typed in the number field. */
	questionCount: string
}

/**
 * @param remaining questions the draft can still take before it holds a full test
 */
export function validateNewGroup(
	values: NewGroupValues,
	remaining: number,
): FormErrors<NewGroupValues> {
	const errors: FormErrors<NewGroupValues> = {}

	if (values.instruction.trim() === '') {
		errors.instruction = 'Vui lòng nhập hướng dẫn của nhóm câu.'
	}

	const count = Number(values.questionCount)
	if (values.questionCount.trim() === '' || !Number.isInteger(count) || count < 1) {
		errors.questionCount = 'Số câu là một số nguyên từ 1.'
	} else if (count > remaining) {
		errors.questionCount = `Đề chỉ còn thêm được ${String(remaining)} câu (tối đa 40).`
	}

	return errors
}
