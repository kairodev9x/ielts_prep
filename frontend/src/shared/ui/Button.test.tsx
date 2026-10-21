import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { Button } from '@/shared/ui/Button'

describe('Button', () => {
  it('is a non-submitting button by default', () => {
    render(<Button>Lưu</Button>)

    expect(screen.getByRole('button', { name: 'Lưu' })).toHaveAttribute('type', 'button')
  })

  it('is disabled and busy while loading, keeping its label', async () => {
    const onClick = vi.fn()
    render(
      <Button isLoading onClick={onClick}>
        Đăng nhập
      </Button>,
    )

    const button = screen.getByRole('button', { name: 'Đăng nhập' })
    expect(button).toBeDisabled()
    expect(button).toHaveAttribute('aria-busy', 'true')

    await userEvent.click(button)
    expect(onClick).not.toHaveBeenCalled()
  })
})
