import { describe, expect, it } from 'vitest'
import { countWords, formatBand, isGradingPending } from '@/features/writing/essay'

describe('countWords', () => {
  it.each([
    ['', 0],
    ['   \n ', 0],
    ['One', 1],
    ['  Public   transport,\nmore than roads. ', 5],
    ['well-known 1,500 people', 3],
  ])('%j → %i', (text, words) => {
    expect(countWords(text)).toBe(words)
  })
})

describe('writing status', () => {
  it('is pending until graded or failed', () => {
    expect(isGradingPending('submitted')).toBe(true)
    expect(isGradingPending('grading')).toBe(true)
    expect(isGradingPending('graded')).toBe(false)
    expect(isGradingPending('failed')).toBe(false)
  })

  it('prints a band with one decimal', () => {
    expect(formatBand(7)).toBe('7.0')
    expect(formatBand(6.5)).toBe('6.5')
  })
})
