import { describe, expect, it } from 'vitest'
import { failureMessage, formatTokens, isImportRunning } from '@/features/imports/importStatus'
import { importJobFixture } from '@/test/importFixtures'

describe('isImportRunning', () => {
  it.each([
    ['uploaded', true],
    ['extracting', true],
    ['succeeded', false],
    ['failed', false],
  ] as const)('%s → %s', (status, running) => {
    expect(isImportRunning(importJobFixture({ status }))).toBe(running)
  })
})

describe('formatTokens', () => {
  it('adds input and output tokens', () => {
    expect(formatTokens(importJobFixture({ inputTokens: 48_000, outputTokens: 9_500 }))).toBe(
      '57.500 token',
    )
  })

  it('is null before the extraction ran', () => {
    expect(formatTokens(importJobFixture({ inputTokens: null, outputTokens: null }))).toBeNull()
  })
})

describe('failureMessage', () => {
  it('explains the failure code', () => {
    expect(failureMessage(importJobFixture({ failureCode: 'unreadable_pdf' }))).toBe(
      'Không đọc được file PDF. Kiểm tra file rồi tải lên lại.',
    )
  })

  it('falls back to a generic message without a code', () => {
    expect(failureMessage(importJobFixture({ status: 'failed', failureCode: null }))).toBe(
      'Import không thành công. Vui lòng thử lại.',
    )
  })
})
