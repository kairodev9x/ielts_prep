import { type ComponentPropsWithRef } from 'react'
import { cx } from '@/shared/lib/cx'
import { type ButtonSize, type ButtonVariant, buttonClassName } from '@/shared/ui/buttonStyles'
import { Spinner } from '@/shared/ui/Spinner'

interface ButtonProps extends ComponentPropsWithRef<'button'> {
  variant?: ButtonVariant
  size?: ButtonSize
  /** Disables the button and shows a spinner; keeps the label so the width does not jump. */
  isLoading?: boolean
  fullWidth?: boolean
}

export function Button({
  variant = 'primary',
  size = 'md',
  isLoading = false,
  fullWidth = false,
  type = 'button',
  disabled,
  className,
  children,
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      disabled={disabled === true || isLoading}
      aria-busy={isLoading || undefined}
      className={cx(buttonClassName({ variant, size, fullWidth }), className)}
      {...props}
    >
      {isLoading && <Spinner size="sm" />}
      {children}
    </button>
  )
}
