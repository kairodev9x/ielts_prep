import { type ComponentPropsWithRef } from 'react'
import { cx } from '@/shared/lib/cx'
import { Field, type FieldProps } from '@/shared/ui/Field'
import { fieldControlClassName } from '@/shared/ui/fieldStyles'

type TextFieldProps = Omit<ComponentPropsWithRef<'input'>, 'children' | 'id' | 'className'> &
  FieldProps

export function TextField({
  label,
  error,
  hint,
  id,
  required,
  className,
  ...inputProps
}: TextFieldProps) {
  return (
    <Field
      label={label}
      error={error}
      hint={hint}
      id={id}
      required={required}
      className={className}
    >
      {(control) => (
        <input
          {...control}
          required={required}
          className={cx('h-10', fieldControlClassName(control['aria-invalid'] === true))}
          {...inputProps}
        />
      )}
    </Field>
  )
}
