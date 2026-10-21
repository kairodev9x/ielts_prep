import { type ReactNode } from 'react'
import { cx } from '@/shared/lib/cx'

export type AlertVariant = 'error' | 'success' | 'warning' | 'info'

interface AlertProps {
  variant?: AlertVariant
  title?: string
  children: ReactNode
  className?: string
}

const styles: Record<AlertVariant, string> = {
  error: 'border-danger-200 bg-danger-50 text-danger-800',
  success: 'border-success-200 bg-success-50 text-success-800',
  warning: 'border-warning-200 bg-warning-50 text-warning-800',
  info: 'border-brand-200 bg-brand-50 text-brand-800',
}

/** Errors interrupt screen readers (role="alert"); other variants are polite (role="status"). */
export function Alert({ variant = 'info', title, children, className }: AlertProps) {
  return (
    <div
      role={variant === 'error' ? 'alert' : 'status'}
      className={cx('rounded-lg border px-4 py-3 text-sm', styles[variant], className)}
    >
      {title !== undefined && <p className="font-semibold">{title}</p>}
      <div className={cx(title !== undefined && 'mt-1')}>{children}</div>
    </div>
  )
}
