import { highlightedWeaknesses } from '@/features/home/homeLogic'
import { useMastery } from '@/features/profile/api/queries'
import { useWritingCriteria } from '@/features/writing/api/queries'
import { TextLink } from '@/shared/ui/TextLink'

/** SPEC US-60 AC1: at most 3 weaknesses to work on. Hidden when there is none yet. */
export function TopWeaknesses() {
  const reading = useMastery()
  const writing = useWritingCriteria()
  const weaknesses = highlightedWeaknesses(reading.data, writing.data)
  if (weaknesses.length === 0) return null

  return (
    <section aria-labelledby="weaknesses-heading" className="flex flex-col gap-3">
      <div className="flex items-baseline justify-between gap-3">
        <h2 id="weaknesses-heading" className="text-base font-semibold text-slate-900">
          Nên luyện thêm
        </h2>
        <TextLink to="/stats" className="text-sm">
          Xem thống kê
        </TextLink>
      </div>
      <ul className="grid gap-2 sm:grid-cols-3">
        {weaknesses.map((weakness) => (
          <li key={weakness.key} className="rounded-2xl border border-danger-200 bg-danger-50 p-4">
            <p className="font-medium text-slate-900">{weakness.label}</p>
            <p className="text-sm text-slate-700">{weakness.detail}</p>
          </li>
        ))}
      </ul>
    </section>
  )
}
