import { EssayForm } from '@/features/writing/components/EssayForm'
import { TextLink } from '@/shared/ui/TextLink'

/** S-40 Viết bài. */
export function WritingNewPage() {
  return (
    <div className="flex flex-col gap-6">
      <title>Viết bài · IELTS Prep</title>
      <header className="space-y-1">
        <TextLink to="/writing" className="text-sm">
          ← Lịch sử Writing
        </TextLink>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Writing Task 2</h1>
        <p className="text-sm text-slate-600">
          AI chấm theo 4 tiêu chí của IELTS và chỉ ra lỗi cụ thể trong bài.
        </p>
      </header>
      <EssayForm />
    </div>
  )
}
