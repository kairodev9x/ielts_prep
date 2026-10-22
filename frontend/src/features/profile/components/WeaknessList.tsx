import { percent } from '@/features/profile/bandChart'
import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { type MasteryOverview } from '@/types/api/stats'

/** SPEC US-50 AC3: the weak question types, weakest first, with the numbers behind each. */
export function WeaknessList({ overview }: { overview: MasteryOverview }) {
  const rule = `Dạng câu có từ ${String(overview.minSampleSize)} câu trở lên và đúng dưới ${percent(overview.weaknessBelow)}.`

  return (
    <section aria-labelledby="weaknesses-heading" className="flex flex-col gap-3">
      <div>
        <h2 id="weaknesses-heading" className="text-base font-semibold text-slate-900">
          Điểm yếu
        </h2>
        <p className="text-sm text-slate-600">{rule}</p>
      </div>
      {overview.weaknesses.length === 0 ? (
        <p className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-600">
          Chưa có điểm yếu nào. Cứ luyện tiếp — dạng câu cần đủ {overview.minSampleSize} câu mới
          được đánh giá.
        </p>
      ) : (
        <ol className="flex flex-col gap-2">
          {overview.weaknesses.map((weakness) => (
            <li
              key={weakness.questionType}
              className="flex items-center justify-between gap-4 rounded-xl border border-danger-200 bg-danger-50 px-4 py-3"
            >
              <span className="font-medium text-slate-900">
                {QUESTION_TYPE_LABELS[weakness.questionType]}
              </span>
              <span className="text-sm text-slate-700 tabular-nums">
                {percent(weakness.mastery ?? 0)} đúng · {weakness.sampleSize} câu
              </span>
            </li>
          ))}
        </ol>
      )}
    </section>
  )
}
