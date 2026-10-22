import { QUESTION_TYPE_LABELS } from '@/shared/ielts/questionTypes'
import { cx } from '@/shared/lib/cx'
import { Badge } from '@/shared/ui/Badge'
import { type QuestionResult } from '@/types/api/practice'

/** SPEC US-32 AC2: every question, the learner's answer, right or wrong, and what counts. */
export function QuestionResultList({ questions }: { questions: QuestionResult[] }) {
  return (
    <ol className="flex flex-col gap-3">
      {questions.map((question) => (
        <li
          key={question.questionId}
          className={cx(
            'flex flex-col gap-2 rounded-xl border bg-white p-4 sm:flex-row sm:items-start sm:justify-between',
            question.isCorrect ? 'border-slate-200' : 'border-danger-200',
          )}
        >
          <div className="flex min-w-0 flex-col gap-1">
            <p className="text-sm text-slate-800">
              <span className="mr-2 font-semibold">Câu {question.number}</span>
              <span lang="en">{question.prompt}</span>
            </p>
            <p className="text-xs text-slate-500">{QUESTION_TYPE_LABELS[question.questionType]}</p>
            <dl className="mt-1 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 text-sm">
              <dt className="text-slate-500">Bạn trả lời</dt>
              <dd
                lang="en"
                className={cx(
                  'font-medium',
                  question.answer === null ? 'text-slate-400 italic' : 'text-slate-900',
                )}
              >
                {question.answer ?? 'Bỏ trống'}
              </dd>
              <dt className="text-slate-500">Đáp án</dt>
              <dd lang="en" className="font-medium text-success-800">
                {question.acceptedAnswers.join(' / ')}
              </dd>
            </dl>
          </div>
          <Badge tone={question.isCorrect ? 'success' : 'danger'} className="self-start">
            {question.isCorrect ? 'Đúng' : 'Sai'}
          </Badge>
        </li>
      ))}
    </ol>
  )
}
