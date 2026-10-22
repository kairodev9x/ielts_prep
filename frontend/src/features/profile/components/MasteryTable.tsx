import { percent } from '@/features/profile/bandChart'
import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { cx } from '@/shared/lib/cx'
import { type MasteryOverview } from '@/types/api/stats'

/**
 * SPEC US-50 AC1–AC2: mastery of every question type as a table with a bar per row.
 * One series, so no legend: the caption names it. The 60 % line marks the weakness
 * threshold; types with too few answers are muted and say so in words.
 */
export function MasteryTable({ overview }: { overview: MasteryOverview }) {
  const threshold = percent(overview.weaknessBelow)

  return (
    <table className="w-full text-left text-sm">
      <caption className="mb-3 text-left">
        <span className="block text-base font-semibold text-slate-900">
          Mức thành thạo theo dạng câu
        </span>
        <span className="block text-sm text-slate-600">
          Tỉ lệ đúng trên {overview.window} câu gần nhất của mỗi dạng. Vạch dọc: ngưỡng {threshold}.
        </span>
      </caption>
      <thead className="sr-only">
        <tr>
          <th scope="col">Dạng câu</th>
          <th scope="col">Tỉ lệ đúng</th>
          <th scope="col">Số câu</th>
        </tr>
      </thead>
      <tbody>
        {overview.questionTypes.map((item) => {
          const share = item.mastery ?? 0
          return (
            <tr key={item.questionType} className="align-middle">
              <th scope="row" className="w-1/3 py-1.5 pr-4 font-normal text-slate-800">
                {QUESTION_TYPE_LABELS[item.questionType]}
              </th>
              <td className="py-1.5">
                <div className="flex items-center gap-2">
                  {/* Bar and threshold share one track, so 60 % means the same place for both. */}
                  <div className="relative h-4 flex-1">
                    <div
                      aria-hidden="true"
                      className="absolute -inset-y-1 w-px bg-slate-300"
                      style={{ left: threshold }}
                    />
                    {share > 0 && (
                      <div
                        aria-hidden="true"
                        className={cx(
                          'absolute inset-y-0 left-0 rounded-r-[4px]',
                          !item.hasEnoughData
                            ? 'bg-slate-500'
                            : item.isWeakness
                              ? 'bg-danger-600'
                              : 'bg-brand-600',
                        )}
                        style={{ width: percent(share) }}
                      />
                    )}
                  </div>
                  <span className="w-14 shrink-0 text-right text-xs font-medium text-slate-700 tabular-nums">
                    {item.mastery === null ? 'Chưa làm' : percent(share)}
                  </span>
                </div>
              </td>
              <td className="w-40 py-1.5 pl-4 text-xs text-slate-600">
                {item.hasEnoughData ? (
                  <>
                    {item.sampleSize} câu
                    {item.isWeakness && (
                      <span className="ml-2 font-medium text-danger-700">Điểm yếu</span>
                    )}
                  </>
                ) : (
                  `Chưa đủ dữ liệu (${String(item.sampleSize)}/${String(overview.minSampleSize)} câu)`
                )}
              </td>
            </tr>
          )
        })}
      </tbody>
    </table>
  )
}
