import { Link } from 'react-router'
import { cx } from '@/shared/lib/cx'

interface BrandProps {
  size?: 'md' | 'lg'
}

export function Brand({ size = 'md' }: BrandProps) {
  return (
    <Link
      to="/"
      className={cx(
        'inline-flex items-center gap-2 font-semibold tracking-tight text-slate-900',
        size === 'lg' ? 'text-2xl' : 'text-lg',
      )}
    >
      <span
        aria-hidden="true"
        className={cx(
          'inline-flex items-center justify-center rounded-lg bg-brand-600 font-bold text-white',
          size === 'lg' ? 'size-10 text-base' : 'size-8 text-sm',
        )}
      >
        IP
      </span>
      IELTS Prep
    </Link>
  )
}
