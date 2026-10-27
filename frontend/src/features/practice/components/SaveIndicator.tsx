import { type SaveStatus } from '@/features/practice/hooks/useAnswerAutosave'
import { cx } from '@/shared/lib/cx'

const labels: Record<SaveStatus, string> = {
  idle: '',
  saving: 'Đang lưu…',
  saved: 'Đã lưu',
  retrying: 'Mất kết nối — đang thử lưu lại…',
  error: 'Chưa lưu được câu trả lời này. Hãy kiểm tra lại câu trả lời.',
}

export function SaveIndicator({ status }: { status: SaveStatus }) {
  return (
    <p
      aria-live="polite"
      className={cx(
        'text-xs',
        status === 'error'
          ? 'text-danger-700'
          : status === 'retrying'
            ? 'text-warning-800'
            : 'text-slate-500',
      )}
    >
      {labels[status]}
    </p>
  )
}
