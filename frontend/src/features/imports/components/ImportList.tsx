import { useImports, useRetryImport } from '@/features/imports/api/queries'
import { ImportListItem } from '@/features/imports/components/ImportListItem'
import { isImportRunning } from '@/features/imports/importStatus'
import { describeError, readDomainError } from '@/shared/api/errors'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { EmptyState } from '@/shared/ui/EmptyState'
import { ErrorState } from '@/shared/ui/ErrorState'
import { Spinner } from '@/shared/ui/Spinner'

function retryErrorMessage(error: unknown): string {
  return readDomainError(error)?.code === 'import_not_retryable'
    ? 'Import này không còn ở trạng thái lỗi. Danh sách đã được cập nhật.'
    : describeError(error)
}

/** S-11: the learner's imports, newest first, refreshed while any is still running. */
export function ImportList() {
  const imports = useImports()
  const retry = useRetryImport()

  if (imports.isPending) {
    return (
      <div className="flex justify-center py-12 text-brand-600">
        <Spinner size="lg" label="Đang tải danh sách import…" />
      </div>
    )
  }

  if (imports.isError) {
    return (
      <ErrorState
        message={describeError(imports.error)}
        onRetry={() => {
          void imports.refetch()
        }}
      />
    )
  }

  if (imports.data.length === 0) {
    return (
      <EmptyState
        title="Chưa có lượt import nào"
        description="Tải lên file PDF đề Reading, chọn trang đề và trang đáp án, hệ thống sẽ dựng thành đề làm trên web."
        action={<ButtonLink to="/imports/new">Tải đề lên</ButtonLink>}
      />
    )
  }

  const runningCount = imports.data.filter(isImportRunning).length

  return (
    <>
      <p aria-live="polite" className="sr-only">
        {runningCount > 0
          ? `${String(runningCount)} import đang xử lý.`
          : 'Không còn import nào đang xử lý.'}
      </p>
      <ul className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white shadow-sm">
        {imports.data.map((importJob) => {
          const isTarget = retry.variables === importJob.id
          return (
            <li key={importJob.id}>
              <ImportListItem
                importJob={importJob}
                onRetry={(id) => {
                  retry.mutate(id)
                }}
                isRetrying={isTarget && retry.isPending}
                retryError={isTarget && retry.isError ? retryErrorMessage(retry.error) : null}
              />
            </li>
          )
        })}
      </ul>
    </>
  )
}
