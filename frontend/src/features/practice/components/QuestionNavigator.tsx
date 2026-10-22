import { cx } from '@/shared/lib/cx'
import { type AttemptSection } from '@/types/api/practice'

interface QuestionNavigatorProps {
  sections: AttemptSection[]
  answers: ReadonlyMap<number, string>
  onGoTo: (sectionId: number, questionId: number) => void
}

/** SPEC US-30 AC4: every question number; answered ones are marked. */
export function QuestionNavigator({ sections, answers, onGoTo }: QuestionNavigatorProps) {
  const questions = sections.flatMap((section) =>
    section.groups.flatMap((group) =>
      group.questions.map((question) => ({ sectionId: section.id, question })),
    ),
  )
  const answered = questions.filter(
    ({ question }) => (answers.get(question.id) ?? '') !== '',
  ).length

  return (
    <nav aria-label="Danh sách câu hỏi" className="flex flex-col gap-2">
      <p className="text-xs text-slate-600">
        Đã trả lời {answered}/{questions.length}
      </p>
      <ul className="flex flex-wrap gap-1.5">
        {questions.map(({ sectionId, question }) => {
          const isAnswered = (answers.get(question.id) ?? '') !== ''
          return (
            <li key={question.id}>
              <button
                type="button"
                aria-label={`Câu ${String(question.number)}${isAnswered ? ', đã trả lời' : ''}`}
                onClick={() => {
                  onGoTo(sectionId, question.id)
                }}
                className={cx(
                  'size-8 rounded-md text-xs font-semibold transition-colors',
                  isAnswered
                    ? 'bg-brand-600 text-white hover:bg-brand-700'
                    : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                )}
              >
                {question.number}
              </button>
            </li>
          )
        })}
      </ul>
    </nav>
  )
}
