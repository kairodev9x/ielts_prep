import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { type QuestionTypeResult } from '@/types/api/practice'

/** SPEC US-32 AC3: right answers per question type in this attempt. */
export function QuestionTypeBreakdown({ results }: { results: QuestionTypeResult[] }) {
  return (
    <table className="w-full text-left text-sm">
      <caption className="mb-2 text-left text-base font-semibold text-slate-900">
        Theo dạng câu
      </caption>
      <thead className="border-b border-slate-200 text-slate-600">
        <tr>
          <th scope="col" className="py-2 font-medium">
            Dạng câu
          </th>
          <th scope="col" className="py-2 text-right font-medium">
            Đúng
          </th>
          <th scope="col" className="w-1/3 py-2 font-medium">
            <span className="sr-only">Tỉ lệ</span>
          </th>
        </tr>
      </thead>
      <tbody className="divide-y divide-slate-100">
        {results.map((result) => {
          const share = result.total === 0 ? 0 : Math.round((result.correct / result.total) * 100)
          return (
            <tr key={result.questionType}>
              <th scope="row" className="py-2 font-normal text-slate-800">
                {QUESTION_TYPE_LABELS[result.questionType]}
              </th>
              <td className="py-2 text-right text-slate-900 tabular-nums">
                {result.correct}/{result.total}
              </td>
              <td className="py-2 pl-4">
                <div className="h-2 rounded-full bg-slate-100" aria-hidden="true">
                  <div
                    className="h-2 rounded-full bg-brand-600"
                    style={{ width: `${String(share)}%` }}
                  />
                </div>
              </td>
            </tr>
          )
        })}
      </tbody>
    </table>
  )
}
