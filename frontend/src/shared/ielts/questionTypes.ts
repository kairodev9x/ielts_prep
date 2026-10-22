import { type QuestionType } from '@/types/api/generated'

/** Every QuestionType, in the order the type picker lists them (docs/GLOSSARY.md). */
export const QUESTION_TYPES = [
  'true_false_not_given',
  'yes_no_not_given',
  'multiple_choice',
  'multiple_choice_multi',
  'matching_headings',
  'matching_information',
  'matching_features',
  'matching_sentence_endings',
  'sentence_completion',
  'summary_completion',
  'summary_completion_from_list',
  'diagram_label_completion',
  'short_answer',
] as const satisfies readonly QuestionType[]

export const QUESTION_TYPE_LABELS: Record<QuestionType, string> = {
  true_false_not_given: 'TRUE / FALSE / NOT GIVEN',
  yes_no_not_given: 'YES / NO / NOT GIVEN',
  multiple_choice: 'Multiple choice (một đáp án)',
  multiple_choice_multi: 'Multiple choice (chọn nhiều đáp án)',
  matching_headings: 'Matching headings',
  matching_information: 'Matching information',
  matching_features: 'Matching features',
  matching_sentence_endings: 'Matching sentence endings',
  sentence_completion: 'Sentence completion',
  summary_completion: 'Summary / note / table completion',
  summary_completion_from_list: 'Summary completion (chọn từ danh sách)',
  diagram_label_completion: 'Diagram label completion',
  short_answer: 'Short answer',
}

/** Types answered from a fixed list rather than the exam's options. */
export const FIXED_CHOICES: Partial<Record<QuestionType, readonly string[]>> = {
  true_false_not_given: ['TRUE', 'FALSE', 'NOT GIVEN'],
  yes_no_not_given: ['YES', 'NO', 'NOT GIVEN'],
}
