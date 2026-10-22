import { ImportUploadForm } from '@/features/imports/components/ImportUploadForm'
import { TextLink } from '@/shared/ui/TextLink'

/** S-10 Upload. */
export function ImportUploadPage() {
  return (
    <div className="flex flex-col gap-6">
      <title>Tải đề lên · IELTS Prep</title>
      <header className="space-y-1">
        <TextLink to="/imports" className="text-sm">
          ← Danh sách import
        </TextLink>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Tải đề Reading lên</h1>
        <p className="text-sm text-slate-600">
          Chọn file PDF, đánh dấu trang đề và trang đáp án. Hệ thống dựng thành bản nháp để bạn
          review trước khi làm bài.
        </p>
      </header>
      <ImportUploadForm />
    </div>
  )
}
