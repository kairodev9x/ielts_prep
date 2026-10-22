import { type ReactNode } from 'react'
import { cx } from '@/shared/lib/cx'

export type BadgeTone = 'neutral' | 'info' | 'success' | 'danger'

interface BadgeProps {
  tone?: BadgeTone
  children: ReactNode
  className?: string
}

const tones: Record<BadgeTone, string> = {
  neutral: 'bg-slate-100 text-slate-700 ring-slate-200',
  info: 'bg-brand-50 text-brand-700 ring-brand-200',
  success: 'bg-success-50 text-success-800 ring-success-200',
  danger: 'bg-danger-50 text-danger-800 ring-danger-200',
}

/** A short status label. The text carries the meaning; the colour only repeats it. */
export function Badge({ tone = 'neutral', children, className }: BadgeProps) {
  return (
    <span
      className={cx(
        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
        tones[tone],
        className,
      )}
    >
      {children}
    </span>
  )
}
