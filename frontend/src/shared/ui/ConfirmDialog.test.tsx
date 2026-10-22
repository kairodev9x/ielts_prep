import { fireEvent, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'

function renderDialog(open: boolean) {
  const onConfirm = vi.fn()
  const onCancel = vi.fn()
  const utils = render(
    <ConfirmDialog
      open={open}
      title="Nộp bài?"
      confirmLabel="Nộp"
      onConfirm={onConfirm}
      onCancel={onCancel}
    >
      Còn 3 câu chưa trả lời.
    </ConfirmDialog>,
  )
  return { ...utils, onConfirm, onCancel }
}

describe('ConfirmDialog', () => {
  it('is a labelled, described dialog when open', () => {
    renderDialog(true)

    const dialog = screen.getByRole('dialog', { name: 'Nộp bài?' })
    expect(dialog).toHaveAccessibleDescription('Còn 3 câu chưa trả lời.')
  })

  it('is hidden when closed', () => {
    renderDialog(false)

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it('reports confirm, cancel and Escape', async () => {
    const { onConfirm, onCancel } = renderDialog(true)

    await userEvent.click(screen.getByRole('button', { name: 'Nộp' }))
    await userEvent.click(screen.getByRole('button', { name: 'Huỷ' }))
    fireEvent(screen.getByRole('dialog'), new Event('cancel', { cancelable: true }))

    expect(onConfirm).toHaveBeenCalledTimes(1)
    expect(onCancel).toHaveBeenCalledTimes(2)
  })
})
