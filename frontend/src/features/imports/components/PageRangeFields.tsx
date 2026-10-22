import { type RefObject } from 'react'
import { TextField } from '@/shared/ui/TextField'

interface PageRangeFieldsProps {
  legend: string
  hint: string
  required?: boolean
  pageCount: number
  from: string
  to: string
  fromError?: string | undefined
  toError?: string | undefined
  fromRef: RefObject<HTMLInputElement | null>
  toRef: RefObject<HTMLInputElement | null>
  onFromChange: (value: string) => void
  onToChange: (value: string) => void
}

/** "Từ trang … đến trang …": the keyboard way to pick what the thumbnails pick by clicking. */
export function PageRangeFields({
  legend,
  hint,
  required = false,
  pageCount,
  from,
  to,
  fromError,
  toError,
  fromRef,
  toRef,
  onFromChange,
  onToChange,
}: PageRangeFieldsProps) {
  return (
    <fieldset className="flex flex-col gap-2">
      <legend className="text-sm font-medium text-slate-700">
        {legend}
        {required && (
          <span aria-hidden="true" className="text-danger-600">
            {' '}
            *
          </span>
        )}
      </legend>
      <p className="text-sm text-slate-500">{hint}</p>
      <div className="grid grid-cols-2 gap-3">
        <TextField
          ref={fromRef}
          label="Từ trang"
          type="number"
          inputMode="numeric"
          min={1}
          max={pageCount}
          required={required}
          value={from}
          error={fromError}
          onChange={(event) => {
            onFromChange(event.target.value)
          }}
        />
        <TextField
          ref={toRef}
          label="Đến trang"
          type="number"
          inputMode="numeric"
          min={1}
          max={pageCount}
          required={required}
          value={to}
          error={toError}
          onChange={(event) => {
            onToChange(event.target.value)
          }}
        />
      </div>
    </fieldset>
  )
}
