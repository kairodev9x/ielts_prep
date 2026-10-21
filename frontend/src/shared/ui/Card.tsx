import { type ComponentPropsWithoutRef } from 'react'
import { cx } from '@/shared/lib/cx'

type CardProps = ComponentPropsWithoutRef<'section'>

export function Card({ className, ...props }: CardProps) {
  return (
    <section
      className={cx('rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8', className)}
      {...props}
    />
  )
}
