import { ImportStatusBadge } from '@/features/imports/components/ImportStatusBadge'
import { failureMessage, formatTokens } from '@/features/imports/importStatus'
import { formatDateTime } from '@/shared/lib/format'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { type ImportJob, type PageRange } from '@/types/api/imports'

interface ImportListItemProps {
  importJob: ImportJob
  onRetry: (id: number) => void
  isRetrying: boolean
  /** Why the last retry of this import was refused, if it was. */
  retryError: string | null
}

function pages(range: PageRange): string {
  return range.from === range.to ? String(range.from) : `${String(range.from)}–${String(range.to)}`
}

/** One row of S-11: what was imported, where it stands, and the next step. */
export function ImportListItem({
  importJob,
  onRetry,
  isRetrying,
  retryError,
}: ImportListItemProps) {
  const tokens = formatTokens(importJob)
  const titleId = `import-${String(importJob.id)}-title`

  return (
    <article aria-labelledby={titleId} className="flex flex-col gap-4 p-5 sm:p-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0 space-y-1">
          <h2 id={titleId} className="truncate text-base font-semibold text-slate-900">
            {importJob.title}
          </h2>
          <p className="text-sm text-slate-600">
            <time dateTime={importJob.createdAt}>{formatDateTime(importJob.createdAt)}</time>
            {importJob.fileName !== null && <> · {importJob.fileName}</>}
          </p>
        </div>
        <ImportStatusBadge status={importJob.status} />
      </div>

      <dl className="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
        <div>
          <dt className="text-slate-500">Trang đề</dt>
          <dd className="font-medium text-slate-800">{pages(importJob.questionPages)}</dd>
        </div>
        <div>
          <dt className="text-slate-500">Trang đáp án</dt>
          <dd className="font-medium text-slate-800">
            {importJob.answerPages === null ? 'Không có' : pages(importJob.answerPages)}
          </dd>
        </div>
        <div>
          <dt className="text-slate-500">Token đã dùng</dt>
          <dd className="font-medium text-slate-800">{tokens ?? '—'}</dd>
        </div>
      </dl>

      {importJob.status === 'failed' && (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <Alert variant="error" className="flex-1">
            {retryError ?? failureMessage(importJob)}
          </Alert>
          <Button
            variant="secondary"
            isLoading={isRetrying}
            onClick={() => {
              onRetry(importJob.id)
            }}
          >
            Thử lại
          </Button>
        </div>
      )}

      {importJob.status === 'succeeded' && importJob.examVersionId !== null && (
        <div>
          <ButtonLink to={`/exam-versions/${String(importJob.examVersionId)}/review`}>
            Review bản nháp
          </ButtonLink>
        </div>
      )}
    </article>
  )
}
