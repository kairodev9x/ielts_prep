import { isImportRunning } from '@/features/imports/importStatus'
import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { WRITING_CRITERION_LABELS } from '@/shared/ielts/writingCriteria'
import { type ImportJob } from '@/types/api/imports'
import { type MasteryOverview } from '@/types/api/stats'
import { type CriterionOverview } from '@/types/api/writing'

/** SPEC US-60 AC1: an import counts as "just finished" for a day. */
const RECENT_IMPORT_MS = 24 * 60 * 60 * 1000

export const MAX_HIGHLIGHTED_WEAKNESSES = 3

/** Imports still running, or finished (either way) in the last day; newest first. */
export function importsToShow(imports: readonly ImportJob[], now: number): ImportJob[] {
  return imports.filter(
    (importJob) =>
      isImportRunning(importJob) || now - Date.parse(importJob.createdAt) < RECENT_IMPORT_MS,
  )
}

export interface HighlightedWeakness {
  key: string
  label: string
  detail: string
}

/**
 * At most 3 weaknesses (SPEC US-60 AC1): Reading types first, weakest first (they rest
 * on more answers), then weak Writing criteria.
 */
export function highlightedWeaknesses(
  reading: MasteryOverview | undefined,
  writing: CriterionOverview | undefined,
): HighlightedWeakness[] {
  const fromReading = (reading?.weaknesses ?? []).map((weakness) => ({
    key: `reading-${weakness.questionType}`,
    label: QUESTION_TYPE_LABELS[weakness.questionType],
    detail: `Reading · đúng ${String(Math.round((weakness.mastery ?? 0) * 100))}% trên ${String(weakness.sampleSize)} câu gần nhất`,
  }))
  const fromWriting = (writing?.criteria ?? [])
    .filter((criterion) => criterion.isWeakness)
    .map((criterion) => ({
      key: `writing-${criterion.criterion}`,
      label: WRITING_CRITERION_LABELS[criterion.criterion],
      detail: `Writing · band trung bình ${(criterion.averageBand ?? 0).toFixed(1)}`,
    }))

  return [...fromReading, ...fromWriting].slice(0, MAX_HIGHLIGHTED_WEAKNESSES)
}
