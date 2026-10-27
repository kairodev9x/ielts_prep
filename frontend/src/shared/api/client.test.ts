import { describe, expect, it } from 'vitest'
import { apiRequest, unwrapData } from '@/shared/api/client'
import {
  ApiError,
  describeError,
  NetworkError,
  readDomainError,
  ValidationError,
} from '@/shared/api/errors'
import { csrfCookieRoute, mockFetch } from '@/test/fetchMock'

describe('apiRequest', () => {
  it('sends JSON headers and returns the parsed body', async () => {
    const { requests } = mockFetch({ 'GET /api/thing': { body: { data: { ok: true } } } })

    await expect(apiRequest('/api/thing')).resolves.toEqual({ data: { ok: true } })
    expect(requests[0]?.headers.get('Accept')).toBe('application/json')
    expect(requests[0]?.headers.get('X-Requested-With')).toBe('XMLHttpRequest')
  })

  it('fetches the CSRF cookie before the first write and sends it as X-XSRF-TOKEN', async () => {
    const { requests } = mockFetch({
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/thing': { status: 201, body: { id: 7 } },
    })

    await apiRequest('/api/thing', { method: 'POST', body: { name: 'x' } })

    expect(requests.map((request) => `${request.method} ${request.path}`)).toEqual([
      'GET /sanctum/csrf-cookie',
      'POST /api/thing',
    ])
    expect(requests[1]?.headers.get('X-XSRF-TOKEN')).toBe('test-xsrf-token')
    expect(requests[1]?.headers.get('Content-Type')).toBe('application/json')
    expect(requests[1]?.body).toEqual({ name: 'x' })
  })

  it('does not fetch the CSRF cookie again when it is already set', async () => {
    document.cookie = 'XSRF-TOKEN=existing%3Dtoken; path=/'
    const { requests } = mockFetch({ 'POST /api/thing': { status: 204 } })

    await expect(apiRequest('/api/thing', { method: 'POST' })).resolves.toBeNull()
    expect(requests).toHaveLength(1)
    expect(requests[0]?.headers.get('X-XSRF-TOKEN')).toBe('existing=token')
  })

  it('refreshes the CSRF cookie and retries once after a 419', async () => {
    document.cookie = 'XSRF-TOKEN=stale; path=/'
    const { requests } = mockFetch({
      'POST /api/thing': [
        { status: 419, body: { message: 'CSRF token mismatch.' } },
        { status: 200, body: {} },
      ],
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
    })

    await apiRequest('/api/thing', { method: 'POST' })

    expect(requests.map((request) => `${request.method} ${request.path}`)).toEqual([
      'POST /api/thing',
      'GET /sanctum/csrf-cookie',
      'POST /api/thing',
    ])
    expect(requests[2]?.headers.get('X-XSRF-TOKEN')).toBe('test-xsrf-token')
  })

  it('turns a 422 into a ValidationError with messages per field', async () => {
    mockFetch({
      'GET /sanctum/csrf-cookie': csrfCookieRoute,
      'POST /api/register': {
        status: 422,
        body: {
          message: 'The email has already been taken.',
          errors: { email: ['The email has already been taken.'] },
        },
      },
    })

    const error = await apiRequest('/api/register', { method: 'POST', body: {} }).catch(
      (caught: unknown) => caught,
    )

    expect(error).toBeInstanceOf(ValidationError)
    expect((error as ValidationError).firstError('email')).toBe('The email has already been taken.')
    expect((error as ValidationError).firstError('name')).toBeUndefined()
  })

  it('turns other failures into an ApiError carrying the status', async () => {
    mockFetch({ 'GET /api/me': { status: 401, body: { message: 'Unauthenticated.' } } })

    const error = await apiRequest('/api/me').catch((caught: unknown) => caught)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).not.toBeInstanceOf(ValidationError)
    expect((error as ApiError).status).toBe(401)
    expect((error as ApiError).message).toBe('Unauthenticated.')
  })

  it('reports a NetworkError when no response arrives', async () => {
    mockFetch({})

    await expect(apiRequest('/api/unreachable')).rejects.toBeInstanceOf(NetworkError)
  })
})

describe('apiRequest with FormData', () => {
  it('sends the form as multipart, leaving the Content-Type to the browser', async () => {
    document.cookie = 'XSRF-TOKEN=token; path=/'
    const { requests } = mockFetch({ 'POST /api/upload': { status: 201, body: { data: {} } } })
    const form = new FormData()
    form.append('title', 'Cambridge 18')

    await apiRequest('/api/upload', { method: 'POST', body: form })

    expect(requests[0]?.body).toBe(form)
    expect(requests[0]?.headers.has('Content-Type')).toBe(false)
  })
})

describe('readDomainError', () => {
  it('reads the code, message and details of a business-rule violation', async () => {
    mockFetch({
      'GET /api/rule': {
        status: 409,
        body: {
          error: { code: 'import_not_retryable', message: 'Not failed.', details: { a: 1 } },
        },
      },
    })

    const error: unknown = await apiRequest('/api/rule').catch((caught: unknown) => caught)

    expect(readDomainError(error)).toEqual({
      code: 'import_not_retryable',
      message: 'Not failed.',
      details: { a: 1 },
    })
  })

  it('returns undefined for other errors', () => {
    expect(readDomainError(new ApiError(500, 'Server Error', { message: 'x' }))).toBeUndefined()
    expect(readDomainError(new NetworkError())).toBeUndefined()
  })
})

describe('describeError', () => {
  it('explains a daily AI limit with its number', () => {
    const limited = (kind: string) =>
      new ApiError(429, 'x', {
        error: { code: 'ai_rate_limited', message: 'x', details: { limit: 10, kind } },
      })

    expect(describeError(limited('ai-import'))).toBe(
      'Bạn đã dùng hết 10 lượt import của hôm nay. Vui lòng quay lại vào ngày mai.',
    )
    expect(describeError(limited('ai-grading'))).toBe(
      'Bạn đã dùng hết 10 lượt chấm bài của hôm nay. Vui lòng quay lại vào ngày mai.',
    )
  })

  it('keeps the generic message for other 429s', () => {
    expect(describeError(new ApiError(429, 'Too Many Attempts.', {}))).toBe(
      'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.',
    )
  })
})

describe('unwrapData', () => {
  it('returns the payload of a Laravel resource', () => {
    expect(unwrapData({ data: { id: 1 } })).toEqual({ id: 1 })
  })

  it('rejects a body without data', () => {
    expect(() => unwrapData({ id: 1 })).toThrow(ApiError)
  })
})
