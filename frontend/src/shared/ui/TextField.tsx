import { type ComponentPropsWithRef, useId } from 'react'
import { cx } from '@/shared/lib/cx'

interface TextFieldProps extends Omit<ComponentPropsWithRef<'input'>, 'children'> {
  label: string
  /** Validation message; marks the input invalid and is announced with it. */
  error?: string | undefined
  /** Helper text shown under the input while there is no error. */
  hint?: string
}

export function TextField({
  label,
  error,
  hint,
  id,
  required,
  className,
  ...inputProps
}: TextFieldProps) {
  const generatedId = useId()
  const inputId = id ?? generatedId
  const hintId = `${inputId}-hint`
  const errorId = `${inputId}-error`
  const hasError = error !== undefined && error !== ''
  const showHint = hint !== undefined && !hasError

  const describedBy = [showHint && hintId, hasError && errorId].filter(Boolean).join(' ')

  return (
    <div className={cx('flex flex-col gap-1.5', className)}>
      <label htmlFor={inputId} className="text-sm font-medium text-slate-700">
        {label}
        {required === true && (
          <span aria-hidden="true" className="text-danger-600">
            {' '}
            *
          </span>
        )}
      </label>
      <input
        id={inputId}
        required={required}
        aria-invalid={hasError || undefined}
        aria-describedby={describedBy === '' ? undefined : describedBy}
        className={cx(
          'h-10 rounded-lg border bg-white px-3 text-sm text-slate-900 shadow-sm transition-colors',
          'placeholder:text-slate-400 focus:outline-2 focus:outline-offset-0',
          hasError
            ? 'border-danger-600 focus:outline-danger-600'
            : 'border-slate-300 focus:border-brand-600 focus:outline-brand-600',
        )}
        {...inputProps}
      />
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
