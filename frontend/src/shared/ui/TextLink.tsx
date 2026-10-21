import { Link, type LinkProps } from 'react-router'
import { cx } from '@/shared/lib/cx'

export function TextLink({ className, ...props }: LinkProps) {
  return (
    <Link
      className={cx(
        'font-medium text-brand-700 underline-offset-4 hover:text-brand-800 hover:underline',
        className,
      )}
      {...props}
    />
  )
}
