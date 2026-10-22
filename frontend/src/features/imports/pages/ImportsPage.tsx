import { ImportList } from '@/features/imports/components/ImportList'
import { ButtonLink } from '@/shared/ui/ButtonLink'

/** S-11 Danh sách import. */
export function ImportsPage() {
  return (
    <div className="flex flex-col gap-6">
      <title>Import đề · IELTS Prep</title>
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div className="space-y-1">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Import đề</h1>
          <p className="text-sm text-slate-600">
            Các lần tải PDF lên. Trạng thái tự cập nhật khi đề đang được xử lý.
          </p>
        </div>
        <ButtonLink to="/imports/new">Tải đề mới</ButtonLink>
      </header>
      <ImportList />
    </div>
  )
}
