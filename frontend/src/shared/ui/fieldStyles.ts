import { cx } from '@/shared/lib/cx'

/** The border, focus and invalid look shared by text inputs, text areas and selects. */
export function fieldControlClassName(hasError: boolean): string {
  return cx(
    'rounded-lg border bg-white px-3 text-sm text-slate-900 shadow-sm transition-colors',
    'placeholder:text-slate-400 focus:outline-2 focus:outline-offset-0',
    'disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-600',
    hasError
      ? 'border-danger-600 focus:outline-danger-600'
      : 'border-slate-300 focus:border-brand-600 focus:outline-brand-600',
  )
}
