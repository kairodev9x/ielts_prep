import { formatBand } from '@/features/writing/essay'
import { WRITING_CRITERION_LABELS } from '@/shared/ielts/writingCriteria'
import { type CriterionScore } from '@/types/api/writing'

/** SPEC US-41 AC1–AC2: one criterion's band, the comment, and the quoted problems. */
export function CriterionScoreCard({ score }: { score: CriterionScore }) {
  const headingId = `criterion-${score.criterion}`

  return (
    <section
      aria-labelledby={headingId}
      className="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5"
    >
      <header className="flex items-baseline justify-between gap-3">
        <h3 id={headingId} className="text-base font-semibold text-slate-900">
          {WRITING_CRITERION_LABELS[score.criterion]}
        </h3>
        <p className="text-2xl font-semibold text-slate-900">
          <span className="sr-only">Band </span>
          {formatBand(score.band)}
        </p>
      </header>
      <p className="text-sm leading-relaxed text-slate-700">{score.feedback}</p>
      {score.issues.length > 0 && (
        <ul className="flex flex-col gap-2">
          {score.issues.map((issue) => (
            <li
              key={`${issue.excerpt}-${issue.suggestion}`}
              className="rounded-lg bg-slate-50 p-3 text-sm"
            >
              <p lang="en">
                <span className="sr-only">Câu gốc: </span>
                <del className="text-danger-700 decoration-danger-600/60">{issue.excerpt}</del>
                <span aria-hidden="true" className="mx-2 text-slate-400">
                  →
                </span>
                <span className="sr-only">, sửa thành: </span>
                <ins className="font-medium text-success-800 no-underline">{issue.suggestion}</ins>
              </p>
              <p className="mt-1 text-slate-600">{issue.explanation}</p>
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}
