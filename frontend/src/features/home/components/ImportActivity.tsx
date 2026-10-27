import { useState } from 'react'
import { useImports } from '@/features/imports/api/queries'
import { ImportStatusBadge } from '@/features/imports/components/ImportStatusBadge'
import { importsToShow } from '@/features/home/homeLogic'
import { TextLink } from '@/shared/ui/TextLink'

/** SPEC US-60 AC1: imports running or just finished. Hidden when there is none. */
export function ImportActivity() {
  const imports = useImports()
  // "Just finished" is judged against when the page opened, keeping render pure.
  const [openedAt] = useState(() => Date.now())
  if (imports.data === undefined) return null
  const shown = importsToShow(imports.data, openedAt)
  if (shown.length === 0) return null

  return (
    <section aria-labelledby="imports-heading" className="flex flex-col gap-3">
      <div className="flex items-baseline justify-between gap-3">
        <h2 id="imports-heading" className="text-base font-semibold text-slate-900">
          Import gần đây
        </h2>
        <TextLink to="/imports" className="text-sm">
          Xem tất cả
        </TextLink>
      </div>
      <ul className="flex flex-col gap-2">
        {shown.map((importJob) => (
          <li
            key={importJob.id}
            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4"
          >
            <p className="font-medium text-slate-900">{importJob.title}</p>
            <div className="flex items-center gap-3">
              <ImportStatusBadge status={importJob.status} />
              {importJob.status === 'succeeded' && importJob.examVersionId !== null && (
                <TextLink
                  to={`/exam-versions/${String(importJob.examVersionId)}/review`}
                  className="text-sm"
                >
                  Review bản nháp
                </TextLink>
              )}
              {importJob.status === 'failed' && (
                <TextLink to="/imports" className="text-sm">
                  Xem lỗi
                </TextLink>
              )}
            </div>
          </li>
        ))}
      </ul>
    </section>
  )
}
