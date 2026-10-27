import { useCurrentLearner } from '@/features/auth/api/queries'
import { useExams } from '@/features/exams/api/queries'
import { ContinueAttempts } from '@/features/home/components/ContinueAttempts'
import { GettingStarted } from '@/features/home/components/GettingStarted'
import { ImportActivity } from '@/features/home/components/ImportActivity'
import { TopWeaknesses } from '@/features/home/components/TopWeaknesses'
import { useImports } from '@/features/imports/api/queries'
import { ButtonLink } from '@/shared/ui/ButtonLink'
import { Spinner } from '@/shared/ui/Spinner'

/** S-00 Trang chủ (SPEC US-60): what to do next. */
export function HomePage() {
  const { data: learner } = useCurrentLearner()
  const exams = useExams()
  const imports = useImports()
  const isNew = exams.data?.length === 0 && imports.data?.length === 0

  return (
    <div className="flex flex-col gap-8">
      <title>Trang chủ · IELTS Prep</title>
      <header className="flex flex-wrap items-end justify-between gap-4">
        <div className="space-y-1">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Xin chào{learner ? `, ${learner.name}` : ''}
          </h1>
          <p className="text-sm text-slate-600">Việc nên làm tiếp theo của bạn.</p>
        </div>
        {!isNew && (
          <div className="flex flex-wrap gap-2">
            <ButtonLink variant="secondary" to="/exams">
              Đề của tôi
            </ButtonLink>
            <ButtonLink variant="secondary" to="/writing/new">
              Viết bài Writing
            </ButtonLink>
          </div>
        )}
      </header>

      {exams.isPending || imports.isPending ? (
        <Spinner size="lg" label="Đang tải…" className="mx-auto text-brand-600" />
      ) : isNew ? (
        <GettingStarted />
      ) : (
        <>
          <ContinueAttempts />
          <ImportActivity />
          <TopWeaknesses />
        </>
      )}
    </div>
  )
}
