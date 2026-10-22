import { type ComponentPropsWithRef } from 'react'
import { cx } from '@/shared/lib/cx'
import { Field, type FieldProps } from '@/shared/ui/Field'
import { fieldControlClassName } from '@/shared/ui/fieldStyles'

type TextAreaFieldProps = Omit<ComponentPropsWithRef<'textarea'>, 'children' | 'id' | 'className'> &
  FieldProps & { textAreaClassName?: string }

export function TextAreaField({
  label,
  error,
  hint,
  id,
  required,
  className,
  textAreaClassName,
  rows = 3,
  ...textAreaProps
}: TextAreaFieldProps) {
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
        <textarea
          {...control}
          rows={rows}
          required={required}
          className={cx(
            'py-2 leading-relaxed',
            fieldControlClassName(control['aria-invalid'] === true),
            textAreaClassName,
          )}
          {...textAreaProps}
        />
      )}
    </Field>
  )
}
