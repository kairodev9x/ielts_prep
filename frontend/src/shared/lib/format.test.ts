import { describe, expect, it } from 'vitest'
import { formatDateTime } from '@/shared/lib/format'

describe('formatDateTime', () => {
  it('shows the full date and the time', () => {
    expect(formatDateTime('2026-10-22T12:00:00+00:00')).toMatch(/^\d{2}:\d{2} 22\/10\/2026$/)
  })
})
