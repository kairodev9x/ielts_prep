import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { RadioGroup } from '@/shared/ui/RadioGroup'

const options = [
  { value: 'a', label: 'Academic' },
  { value: 'g', label: 'General Training' },
] as const

describe('RadioGroup', () => {
  it('groups the radios under the legend and checks the current value', () => {
    render(<RadioGroup legend="Module" options={options} value="a" onChange={vi.fn()} />)

    const group = screen.getByRole('group', { name: 'Module' })
    expect(group).toBeInTheDocument()
    expect(screen.getByRole('radio', { name: 'Academic' })).toBeChecked()
    expect(screen.getByRole('radio', { name: 'General Training' })).not.toBeChecked()
  })

  it('reports the chosen value', async () => {
    const onChange = vi.fn()
    render(<RadioGroup legend="Module" options={options} value="a" onChange={onChange} />)

    await userEvent.click(screen.getByRole('radio', { name: 'General Training' }))

    expect(onChange).toHaveBeenCalledWith('g')
  })
})
