import { type SaveStatus } from '@/features/practice/hooks/useAnswerAutosave'
import { cx } from '@/shared/lib/cx'

const labels: Record<SaveStatus, string> = {
  idle: '',
  saving: 'Đang lưu…',
  saved: 'Đã lưu',
  error: 'Chưa lưu được — sẽ thử lại khi bạn sửa câu trả lời',
}

export function SaveIndicator({ status }: { status: SaveStatus }) {
  return (
    <p
      aria-live="polite"
      className={cx('text-xs', status === 'error' ? 'text-danger-700' : 'text-slate-500')}
    >
      {labels[status]}
    </p>
  )
}
