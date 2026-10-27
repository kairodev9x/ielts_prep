import { WritingHistory } from '@/features/writing/components/WritingHistory'
import { ButtonLink } from '@/shared/ui/ButtonLink'

/** S-42 Lịch sử Writing. */
export function WritingHistoryPage() {
  return (
    <div className="flex flex-col gap-6">
      <title>Writing · IELTS Prep</title>
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div className="space-y-1">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Writing</h1>
          <p className="text-sm text-slate-600">Các bài Task 2 bạn đã nộp và band qua thời gian.</p>
        </div>
        <ButtonLink to="/writing/new">Viết bài mới</ButtonLink>
      </header>
      <WritingHistory />
    </div>
  )
}
