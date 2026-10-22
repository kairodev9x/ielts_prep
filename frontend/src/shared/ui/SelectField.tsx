import { type ComponentPropsWithRef } from 'react'
import { cx } from '@/shared/lib/cx'
import { Field, type FieldProps } from '@/shared/ui/Field'
import { fieldControlClassName } from '@/shared/ui/fieldStyles'

interface SelectOption<TValue extends string> {
  value: TValue
  label: string
}

type SelectFieldProps<TValue extends string> = Omit<
  ComponentPropsWithRef<'select'>,
  'children' | 'id' | 'className' | 'value' | 'onChange'
> &
  FieldProps & {
    options: readonly SelectOption<TValue>[]
    value: TValue
    onChange: (value: TValue) => void
  }

export function SelectField<TValue extends string>({
  label,
  error,
  hint,
  id,
  required,
  className,
  options,
  value,
  onChange,
  ...selectProps
}: SelectFieldProps<TValue>) {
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
        <select
          {...control}
          required={required}
          value={value}
          onChange={(event) => {
            const chosen = options.find((option) => option.value === event.target.value)
            if (chosen !== undefined) onChange(chosen.value)
          }}
          className={cx('h-10', fieldControlClassName(control['aria-invalid'] === true))}
          {...selectProps}
        >
          {options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      )}
    </Field>
  )
}
