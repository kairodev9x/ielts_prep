import { ExamLibrary } from '@/features/exams/components/ExamLibrary'

/** S-20 Thư viện đề. */
export function LibraryPage() {
  return (
    <div className="flex flex-col gap-6">
      <title>Đề của tôi · IELTS Prep</title>
      <header className="space-y-1">
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Đề của tôi</h1>
        <p className="text-sm text-slate-600">
          Luyện tập từng passage không giới hạn giờ, hoặc thi thử cả đề trong 60 phút.
        </p>
      </header>
      <ExamLibrary />
    </div>
  )
}
