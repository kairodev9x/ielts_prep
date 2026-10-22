import { describe, expect, it } from 'vitest'
import {
  cleanAnswers,
  cleanOptions,
  nullIfBlank,
  sameAnswers,
  sameOptions,
} from '@/features/exams/editorValues'

describe('editor values', () => {
  it('nullIfBlank trims and turns blank into null', () => {
    expect(nullIfBlank('  The history of glass ')).toBe('The history of glass')
    expect(nullIfBlank('   ')).toBeNull()
  })

  it('cleanOptions trims rows and drops blank ones', () => {
    expect(
      cleanOptions([
        { label: ' A ', text: ' first ' },
        { label: '', text: '  ' },
      ]),
    ).toEqual([{ label: 'A', text: 'first' }])
    expect(cleanOptions([{ label: '', text: '' }])).toBeNull()
  })

  it('cleanAnswers trims, drops blanks and duplicates', () => {
    expect(cleanAnswers([' ten', '', '10 ', 'ten'])).toEqual(['ten', '10'])
  })

  it('sameOptions compares rows in order', () => {
    expect(sameOptions(null, null)).toBe(true)
    expect(sameOptions([{ label: 'A', text: 'x' }], null)).toBe(false)
    expect(sameOptions([{ label: 'A', text: 'x' }], [{ label: 'A', text: 'y' }])).toBe(false)
  })

  it('sameAnswers ignores order', () => {
    expect(sameAnswers(['ten', '10'], ['10', 'ten'])).toBe(true)
    expect(sameAnswers(['ten'], ['ten', '10'])).toBe(false)
  })
})
