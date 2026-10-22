import { type ComponentPropsWithRef, useId } from 'react'
import { cx } from '@/shared/lib/cx'

interface PdfFileFieldProps {
  ref?: ComponentPropsWithRef<'input'>['ref']
  file: File | null
  error?: string | undefined
  onSelect: (file: File) => void
}

const sizeFormat = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 })

function megabytes(bytes: number): string {
  return `${sizeFormat.format(bytes / 1024 / 1024)} MB`
}

/** SPEC US-10 AC1: PDF only, at most 50 MB (checked by the caller as soon as a file is picked). */
export function PdfFileField({ ref, file, error, onSelect }: PdfFileFieldProps) {
  const id = useId()
  const hintId = `${id}-hint`
  const errorId = `${id}-error`
  const hasError = error !== undefined

  return (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={id} className="text-sm font-medium text-slate-700">
        File PDF
        <span aria-hidden="true" className="text-danger-600">
          {' '}
          *
        </span>
      </label>
      <input
        ref={ref}
        id={id}
        type="file"
        accept="application/pdf,.pdf"
        required
        aria-invalid={hasError || undefined}
        aria-describedby={hasError ? errorId : hintId}
        onChange={(event) => {
          const chosen = event.target.files?.[0]
          if (chosen !== undefined) onSelect(chosen)
        }}
        className={cx(
          'block w-full rounded-lg border bg-white text-sm text-slate-700 shadow-sm',
          'file:mr-4 file:border-0 file:border-r file:border-slate-200 file:bg-slate-50 file:px-4 file:py-2.5 file:font-medium file:text-slate-800 hover:file:bg-slate-100',
          hasError ? 'border-danger-600' : 'border-slate-300',
        )}
      />
      {hasError ? (
        <p id={errorId} className="text-sm text-danger-700">
          {error}
        </p>
      ) : (
        <p id={hintId} className="text-sm text-slate-500">
          {file === null
            ? 'Đề Reading dạng PDF, tối đa 50 MB.'
            : `${file.name} · ${megabytes(file.size)}`}
        </p>
      )}
    </div>
  )
}
