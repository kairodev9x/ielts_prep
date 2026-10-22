import { MAX_SELECTED_PAGES } from '@/features/imports/uploadForm'
import { cx } from '@/shared/lib/cx'

/** SPEC US-10 AC3: the running total against the limit, announced as it changes. */
export function SelectedPagesSummary({ id, selected }: { id: string; selected: number }) {
  const overLimit = selected > MAX_SELECTED_PAGES

  return (
    <p
      id={id}
      aria-live="polite"
      className={cx('text-sm', overLimit ? 'font-medium text-danger-700' : 'text-slate-600')}
    >
      Đã chọn {selected}/{MAX_SELECTED_PAGES} trang.
      {overLimit && ` Mỗi lần import tối đa ${String(MAX_SELECTED_PAGES)} trang — hãy bớt trang.`}
    </p>
  )
}
