import { IMPORT_STATUS_LABELS, isImportRunning } from '@/features/imports/importStatus'
import { Badge, type BadgeTone } from '@/shared/ui/Badge'
import { Spinner } from '@/shared/ui/Spinner'
import { type ImportStatus } from '@/types/api/imports'

const tones: Record<ImportStatus, BadgeTone> = {
  uploaded: 'neutral',
  extracting: 'info',
  succeeded: 'success',
  failed: 'danger',
}

export function ImportStatusBadge({ status }: { status: ImportStatus }) {
  return (
    <Badge tone={tones[status]}>
      {isImportRunning({ status }) && <Spinner size="sm" className="size-3" />}
      {IMPORT_STATUS_LABELS[status]}
    </Badge>
  )
}
