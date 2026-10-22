import { type ReactNode, useId } from 'react'
import { cx } from '@/shared/lib/cx'

export interface ControlProps {
  id: string
  'aria-invalid': true | undefined
  'aria-describedby': string | undefined
}

export interface FieldProps {
  label: string
  /** Validation message; marks the control invalid and is announced with it. */
  error?: string | undefined
  /** Helper text shown under the control while there is no error. */
  hint?: string | undefined
  required?: boolean | undefined
  id?: string | undefined
  className?: string | undefined
}

/**
 * Label, hint and error around one form control, wired with ids so the control is
 * announced with its message. The control itself comes from the render function.
 */
export function Field({
  label,
  error,
  hint,
  required,
  id,
  className,
  children,
}: FieldProps & { children: (control: ControlProps) => ReactNode }) {
  const generatedId = useId()
  const controlId = id ?? generatedId
  const hintId = `${controlId}-hint`
  const errorId = `${controlId}-error`
  const hasError = error !== undefined && error !== ''
  const showHint = hint !== undefined && !hasError
  const describedBy = [showHint && hintId, hasError && errorId].filter(Boolean).join(' ')

  return (
    <div className={cx('flex flex-col gap-1.5', className)}>
      <label htmlFor={controlId} className="text-sm font-medium text-slate-700">
        {label}
        {required === true && (
          <span aria-hidden="true" className="text-danger-600">
            {' '}
            *
          </span>
        )}
      </label>
      {children({
        id: controlId,
        'aria-invalid': hasError || undefined,
        'aria-describedby': describedBy === '' ? undefined : describedBy,
      })}
      {showHint && (
        <p id={hintId} className="text-sm text-slate-500">
          {hint}
        </p>
      )}
      {hasError && (
        <p id={errorId} className="text-sm text-danger-700">
          {error}
        </p>
      )}
    </div>
  )
}
