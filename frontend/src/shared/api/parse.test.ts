import { describe, expect, it } from 'vitest'
import { ApiError } from '@/shared/api/errors'
import {
  readBoolean,
  readList,
  readNullable,
  readNumber,
  readOneOf,
  readRecord,
  readString,
} from '@/shared/api/parse'

describe('payload readers', () => {
  it('return values of the expected type', () => {
    expect(readString('a', 'x')).toBe('a')
    expect(readNumber(3, 'x')).toBe(3)
    expect(readBoolean(false, 'x')).toBe(false)
    expect(readOneOf(['a', 'b'] as const)('b', 'x')).toBe('b')
    expect(readNullable(readString)(null, 'x')).toBeNull()
    expect(readList(readNumber)([1, 2], 'x')).toEqual([1, 2])
    expect(readRecord({ a: 1 }, 'x')).toEqual({ a: 1 })
  })

  it('name the path of the first wrong value', () => {
    expect(() => readList(readNumber)([1, 'two'], 'data.ids')).toThrow(
      new ApiError(200, 'Unexpected API payload: data.ids[1] should be a number.', 'two'),
    )
    expect(() => readOneOf(['a', 'b'] as const)('c', 'kind')).toThrow(/kind should be a \| b/)
    expect(() => readRecord([], 'data')).toThrow(/data should be an object/)
  })
})
