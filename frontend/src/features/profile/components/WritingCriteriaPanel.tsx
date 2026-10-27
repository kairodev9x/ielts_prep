import { useWritingCriteria } from '@/features/writing/api/queries'
import { formatBand } from '@/features/writing/essay'
import { describeError } from '@/shared/api/errors'
import { WRITING_CRITERION_LABELS } from '@/shared/ielts/writingCriteria'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

/** SPEC US-50 AC5: mean band per Writing criterion over the latest essays, weak ones marked. */
export function WritingCriteriaPanel() {
  const criteria = useWritingCriteria()

  if (criteria.isPending) {
    return (
      <Spinner size="lg" label="Đang tải tiêu chí Writing…" className="mx-auto text-brand-600" />
    )
  }
  if (criteria.isError) {
    return (
      <ErrorState
        message={describeError(criteria.error)}
        onRetry={() => {
          void criteria.refetch()
        }}
      />
    )
  }

  const data = criteria.data
  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5">
      <table className="w-full text-left text-sm">
        <caption className="mb-3 text-left">
          <span className="block text-base font-semibold text-slate-900">Tiêu chí Writing</span>
          <span className="block text-sm text-slate-600">
            Band trung bình trên {data.window} bài gần nhất. Điểm yếu: từ {data.minEssays} bài trở
            lên và thấp hơn các tiêu chí khác từ {data.gap} band.
          </span>
        </caption>
        <thead className="border-b border-slate-200 text-slate-600">
          <tr>
            <th scope="col" className="py-2 font-medium">
              Tiêu chí
            </th>
            <th scope="col" className="py-2 text-right font-medium">
              Band trung bình
            </th>
            <th scope="col" className="py-2 text-right font-medium">
              Số bài
            </th>
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {data.criteria.map((item) => (
            <tr key={item.criterion}>
              <th scope="row" className="py-2 font-normal text-slate-800">
                {WRITING_CRITERION_LABELS[item.criterion]}
                {item.isWeakness && (
                  <span className="ml-2 font-medium text-danger-700">Điểm yếu</span>
                )}
              </th>
              <td className="py-2 text-right font-semibold text-slate-900 tabular-nums">
                {item.averageBand === null ? '—' : formatBand(item.averageBand)}
              </td>
              <td className="py-2 text-right text-slate-600 tabular-nums">{item.sampleSize}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  )
}
