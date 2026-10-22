import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'

interface SaveBarProps {
  isDirty: boolean
  isSaving: boolean
  /** Shown after the latest save went through and nothing changed since. */
  justSaved: boolean
  error: string | null
}

/** SPEC US-12 AC4: an explicit save, with the block's state next to it. */
export function SaveBar({ isDirty, isSaving, justSaved, error }: SaveBarProps) {
  return (
    <div className="flex flex-col gap-2">
      {error !== null && <Alert variant="error">{error}</Alert>}
      <div className="flex items-center justify-end gap-3">
        <p aria-live="polite" className="text-sm text-slate-500">
          {isDirty ? 'Chưa lưu thay đổi' : justSaved ? 'Đã lưu' : ''}
        </p>
        <Button type="submit" size="sm" disabled={!isDirty} isLoading={isSaving}>
          Lưu
        </Button>
      </div>
    </div>
  )
}
