import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { ListSkeleton } from '@/shared/ui/Skeleton'

describe('ListSkeleton', () => {
  it('announces what is loading and hides the placeholders', () => {
    const { container } = render(<ListSkeleton label="Đang tải danh sách…" rows={2} />)

    expect(screen.getByRole('status')).toHaveTextContent('Đang tải danh sách…')
    expect(container.querySelectorAll('[aria-hidden="true"]')).toHaveLength(6)
  })
})
