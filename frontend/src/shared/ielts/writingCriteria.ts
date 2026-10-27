import { type WritingCriterion } from '@/types/api/generated'

/** Every criterion in the order IELTS lists them (docs/GLOSSARY.md). */
export const WRITING_CRITERIA = [
  'task_response',
  'coherence_cohesion',
  'lexical_resource',
  'grammatical_range',
] as const satisfies readonly WritingCriterion[]

export const WRITING_CRITERION_LABELS: Record<WritingCriterion, string> = {
  task_response: 'Task Response',
  coherence_cohesion: 'Coherence & Cohesion',
  lexical_resource: 'Lexical Resource',
  grammatical_range: 'Grammatical Range & Accuracy',
}
