import { useCurrentLearner } from '@/features/auth/api/queries'
import { EmptyState } from '@/shared/ui/EmptyState'

/** S-00. Recent exams, unfinished attempts and weaknesses arrive in M6-01. */
export function HomePage() {
  const { data: learner } = useCurrentLearner()

  return (
    <div className="flex flex-col gap-8">
      <title>Trang chủ · IELTS Prep</title>
      <header className="space-y-1">
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
          Xin chào{learner ? `, ${learner.name}` : ''}
        </h1>
        <p className="text-sm text-slate-600">Đây là nơi bạn theo dõi việc ôn luyện của mình.</p>
      </header>

      <EmptyState
        title="Chưa có đề nào"
        description="Bạn sẽ bắt đầu bằng việc import một đề Reading từ file PDF. Tính năng này đang được xây dựng."
      />
    </div>
  )
}
