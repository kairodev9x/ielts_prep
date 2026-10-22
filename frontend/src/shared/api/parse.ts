import { ApiError } from '@/shared/api/errors'
import { isRecord } from '@/shared/lib/guards'

/*
 * Small runtime checks for API payloads: a response is checked before the app trusts
 * its type. Each reader throws an ApiError naming what was wrong.
 */

export type Reader<T> = (value: unknown, path: string) => T

function fail(path: string, expected: string, value: unknown): never {
  throw new ApiError(200, `Unexpected API payload: ${path} should be ${expected}.`, value)
}

export function readRecord(value: unknown, path: string): Record<string, unknown> {
  return isRecord(value) ? value : fail(path, 'an object', value)
}

export const readString: Reader<string> = (value, path) =>
  typeof value === 'string' ? value : fail(path, 'a string', value)

export const readNumber: Reader<number> = (value, path) =>
  typeof value === 'number' ? value : fail(path, 'a number', value)

export const readBoolean: Reader<boolean> = (value, path) =>
  typeof value === 'boolean' ? value : fail(path, 'a boolean', value)

export function readOneOf<T extends string>(allowed: readonly T[]): Reader<T> {
  return (value, path) =>
    allowed.find((item) => item === value) ?? fail(path, allowed.join(' | '), value)
}

export function readNullable<T>(reader: Reader<T>): Reader<T | null> {
  return (value, path) => (value === null ? null : reader(value, path))
}

export function readList<T>(reader: Reader<T>): Reader<T[]> {
  return (value, path) =>
    Array.isArray(value)
      ? value.map((item, index) => reader(item, `${path}[${String(index)}]`))
      : fail(path, 'a list', value)
}
