import { type KeyboardEvent, type ReactNode, useId, useRef } from 'react'
import { cx } from '@/shared/lib/cx'

export interface TabItem<TKey extends string> {
  key: TKey
  label: ReactNode
  panel: ReactNode
}

interface TabsProps<TKey extends string> {
  label: string
  items: readonly TabItem<TKey>[]
  selected: TKey
  onSelect: (key: TKey) => void
  className?: string
}

/**
 * WAI-ARIA tabs with automatic activation: arrow keys, Home and End move between tabs.
 * Every panel stays mounted (hidden when inactive), so unsaved input in one tab
 * survives switching to another.
 */
export function Tabs<TKey extends string>({
  label,
  items,
  selected,
  onSelect,
  className,
}: TabsProps<TKey>) {
  const baseId = useId()
  const tabRefs = useRef(new Map<TKey, HTMLButtonElement>())

  function focusTab(index: number) {
    const item = items[(index + items.length) % items.length]
    if (item === undefined) return
    onSelect(item.key)
    tabRefs.current.get(item.key)?.focus()
  }

  function handleKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
    const current = items.findIndex((item) => item.key === selected)
    const moves: Partial<Record<string, number>> = {
      ArrowRight: current + 1,
      ArrowLeft: current - 1,
      Home: 0,
      End: items.length - 1,
    }
    const target = moves[event.key]
    if (target === undefined) return
    event.preventDefault()
    focusTab(target)
  }

  return (
    <div className={className}>
      <div role="tablist" aria-label={label} className="flex gap-1 border-b border-slate-200">
        {items.map((item) => {
          const isSelected = item.key === selected
          return (
            <button
              key={item.key}
              ref={(element) => {
                if (element === null) tabRefs.current.delete(item.key)
                else tabRefs.current.set(item.key, element)
              }}
              type="button"
              role="tab"
              id={`${baseId}-tab-${item.key}`}
              aria-selected={isSelected}
              aria-controls={`${baseId}-panel-${item.key}`}
              tabIndex={isSelected ? 0 : -1}
              onKeyDown={handleKeyDown}
              onClick={() => {
                onSelect(item.key)
              }}
              className={cx(
                '-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors',
                isSelected
                  ? 'border-brand-600 text-brand-700'
                  : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900',
              )}
            >
              {item.label}
            </button>
          )
        })}
      </div>
      {items.map((item) => (
        <div
          key={item.key}
          role="tabpanel"
          id={`${baseId}-panel-${item.key}`}
          aria-labelledby={`${baseId}-tab-${item.key}`}
          hidden={item.key !== selected}
          className="pt-6"
        >
          {item.panel}
        </div>
      ))}
    </div>
  )
}
