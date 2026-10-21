import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { TextField } from '@/shared/ui/TextField'

describe('TextField', () => {
  it('labels the input', () => {
    render(<TextField label="Email" />)

    expect(screen.getByLabelText('Email')).toBeInstanceOf(HTMLInputElement)
  })

  it('describes the input with its hint while valid', () => {
    render(<TextField label="Mật khẩu" hint="Ít nhất 8 ký tự." />)

    const input = screen.getByLabelText('Mật khẩu')
    expect(input).toHaveAccessibleDescription('Ít nhất 8 ký tự.')
    expect(input).not.toHaveAttribute('aria-invalid')
  })

  it('marks the input invalid and replaces the hint with the error', () => {
    render(<TextField label="Mật khẩu" hint="Ít nhất 8 ký tự." error="Mật khẩu quá ngắn." />)

    const input = screen.getByLabelText('Mật khẩu')
    expect(input).toHaveAttribute('aria-invalid', 'true')
    expect(input).toHaveAccessibleDescription('Mật khẩu quá ngắn.')
    expect(screen.queryByText('Ít nhất 8 ký tự.')).not.toBeInTheDocument()
  })

  it('shows a visual required marker hidden from screen readers', () => {
    render(<TextField label="Email" required />)

    expect(screen.getByLabelText(/Email/)).toBeRequired()
    expect(screen.getByText('*')).toHaveAttribute('aria-hidden', 'true')
  })
})
