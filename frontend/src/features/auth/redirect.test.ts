import { describe, expect, it } from 'vitest'
import { loginPathFor, safeRedirectPath } from '@/features/auth/redirect'

describe('safeRedirectPath', () => {
  it.each([
    ['/exams/3?tab=review', '/exams/3?tab=review'],
    ['/', '/'],
  ])('keeps the in-app path %s', (input, expected) => {
    expect(safeRedirectPath(input)).toBe(expected)
  })

  it.each([
    [null],
    [''],
    ['https://evil.example'],
    ['//evil.example'],
    ['/\\evil.example'],
    ['javascript:alert(1)'],
  ])('falls back to / for %s', (input) => {
    expect(safeRedirectPath(input)).toBe('/')
  })
})

describe('loginPathFor', () => {
  it('omits the redirect for the home page', () => {
    expect(loginPathFor('/')).toBe('/login')
  })

  it('encodes the path to come back to', () => {
    expect(loginPathFor('/exams/3?tab=review')).toBe('/login?redirect=%2Fexams%2F3%3Ftab%3Dreview')
  })
})
