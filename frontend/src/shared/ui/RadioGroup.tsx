import { useId } from 'react'
import { cx } from '@/shared/lib/cx'

export interface RadioOption<TValue extends string> {
  value: TValue
  label: string
  description?: string
}

interface RadioGroupProps<TValue extends string> {
  legend: string
  options: readonly RadioOption<TValue>[]
  value: TValue
  onChange: (value: TValue) => void
  /** Side by side (default) or stacked. */
  orientation?: 'horizontal' | 'vertical'
  className?: string
}

/** Native radios in a fieldset: arrow keys, labels and the legend work as screen readers expect. */
export function RadioGroup<TValue extends string>({
  legend,
  options,
  value,
  onChange,
  orientation = 'horizontal',
  className,
}: RadioGroupProps<TValue>) {
  const name = useId()

  return (
    <fieldset className={cx('flex flex-col gap-1.5', className)}>
      <legend className="mb-1.5 text-sm font-medium text-slate-700">{legend}</legend>
      <div className={cx('flex gap-2', orientation === 'vertical' ? 'flex-col' : 'flex-wrap')}>
        {options.map((option) => {
          const checked = option.value === value
          return (
            <label
              key={option.value}
              className={cx(
                'flex cursor-pointer items-start gap-2.5 rounded-lg border px-3 py-2 text-sm transition-colors',
                'has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600',
                checked
                  ? 'border-brand-600 bg-brand-50 text-brand-800'
                  : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
              )}
            >
              <input
                type="radio"
                name={name}
                value={option.value}
                checked={checked}
                onChange={() => {
                  onChange(option.value)
                }}
                className="mt-0.5 accent-brand-600 focus-visible:outline-none"
              />
              <span className="flex flex-col">
                <span className="font-medium">{option.label}</span>
                {option.description !== undefined && (
                  <span className="text-xs text-slate-500">{option.description}</span>
                )}
              </span>
            </label>
          )
        })}
      </div>
    </fieldset>
  )
}
