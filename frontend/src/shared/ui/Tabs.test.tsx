import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it } from 'vitest'
import { Tabs } from '@/shared/ui/Tabs'

function Example() {
  const [selected, setSelected] = useState<'a' | 'b' | 'c'>('a')
  return (
    <Tabs
      label="Passages"
      selected={selected}
      onSelect={setSelected}
      items={[
        { key: 'a', label: 'One', panel: <input aria-label="Field one" /> },
        { key: 'b', label: 'Two', panel: <p>Panel two</p> },
        { key: 'c', label: 'Three', panel: <p>Panel three</p> },
      ]}
    />
  )
}

describe('Tabs', () => {
  it('shows the selected panel, labelled by its tab', async () => {
    render(<Example />)

    expect(screen.getByRole('tab', { name: 'One' })).toHaveAttribute('aria-selected', 'true')
    expect(screen.getByRole('tabpanel', { name: 'One' })).toBeVisible()

    await userEvent.click(screen.getByRole('tab', { name: 'Two' }))

    expect(screen.getByRole('tabpanel', { name: 'Two' })).toHaveTextContent('Panel two')
    expect(screen.queryByRole('tabpanel', { name: 'One' })).not.toBeInTheDocument()
  })

  it('moves with the arrow keys, wrapping around, and Home / End', async () => {
    render(<Example />)
    await userEvent.click(screen.getByRole('tab', { name: 'One' }))

    await userEvent.keyboard('{ArrowLeft}')
    expect(screen.getByRole('tab', { name: 'Three' })).toHaveFocus()
    expect(screen.getByRole('tab', { name: 'Three' })).toHaveAttribute('aria-selected', 'true')

    await userEvent.keyboard('{Home}')
    expect(screen.getByRole('tab', { name: 'One' })).toHaveFocus()
    await userEvent.keyboard('{End}{ArrowRight}')
    expect(screen.getByRole('tab', { name: 'One' })).toHaveFocus()
  })

  it('keeps input in a hidden panel', async () => {
    render(<Example />)
    await userEvent.type(screen.getByLabelText('Field one'), 'kept')

    await userEvent.click(screen.getByRole('tab', { name: 'Two' }))
    await userEvent.click(screen.getByRole('tab', { name: 'One' }))

    expect(screen.getByLabelText('Field one')).toHaveValue('kept')
  })
})
