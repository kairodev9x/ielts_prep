import { Link, type LinkProps } from 'react-router'
import { cx } from '@/shared/lib/cx'
import { type ButtonSize, type ButtonVariant, buttonClassName } from '@/shared/ui/buttonStyles'

interface ButtonLinkProps extends LinkProps {
  variant?: ButtonVariant
  size?: ButtonSize
  fullWidth?: boolean
}

/** Navigation that looks like a button: a link for screen readers, a button to the eye. */
export function ButtonLink({ variant, size, fullWidth, className, ...props }: ButtonLinkProps) {
  return (
    <Link className={cx(buttonClassName({ variant, size, fullWidth }), className)} {...props} />
  )
}
