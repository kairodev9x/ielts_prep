import { readCookie } from '@/shared/api/cookies'
import { ApiError, NetworkError, ValidationError, type FieldErrors } from '@/shared/api/errors'
import { isRecord, isStringArray } from '@/shared/lib/guards'

/*
 * The single place that talks HTTP to the Laravel API (Sanctum SPA cookie auth, ADR-0010).
 * Every request is same-origin: Vite proxies /api and /sanctum in development.
 */

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

export interface RequestOptions {
  method?: Method
  /** Sent as JSON, or as multipart when it is FormData (file uploads). */
  body?: unknown
  signal?: AbortSignal
}

const XSRF_COOKIE = 'XSRF-TOKEN'
const CSRF_COOKIE_URL = '/sanctum/csrf-cookie'
const CSRF_MISMATCH = 419

/**
 * Send a request and return the parsed JSON body (null for empty responses).
 * Throws ValidationError (422), ApiError (other non-2xx) or NetworkError.
 */
export async function apiRequest(path: string, options: RequestOptions = {}): Promise<unknown> {
  const method = options.method ?? 'GET'
  const isWrite = method !== 'GET'

  if (isWrite && readCookie(XSRF_COOKIE) === undefined) {
    await fetchCsrfCookie()
  }

  let response = await send(path, method, options)

  // The session (and its CSRF token) expired: get a fresh token and retry once.
  if (isWrite && response.status === CSRF_MISMATCH) {
    await fetchCsrfCookie()
    response = await send(path, method, options)
  }

  return parseResponse(response)
}

/** Laravel API resources wrap their payload in { data: ... }. */
export function unwrapData(body: unknown): unknown {
  if (!isRecord(body) || !('data' in body)) {
    throw new ApiError(200, 'Unexpected response shape: missing "data".', body)
  }
  return body['data']
}

async function fetchCsrfCookie(): Promise<void> {
  const response = await send(CSRF_COOKIE_URL, 'GET', {})
  if (!response.ok) {
    throw new ApiError(response.status, 'Could not obtain a CSRF cookie.', null)
  }
}

async function send(path: string, method: Method, options: RequestOptions): Promise<Response> {
  const headers = new Headers({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' })
  const token = readCookie(XSRF_COOKIE)
  if (token !== undefined) {
    headers.set('X-XSRF-TOKEN', token)
  }

  let body: BodyInit | undefined
  if (options.body instanceof FormData) {
    // The browser sets the multipart Content-Type with its boundary.
    body = options.body
  } else if (options.body !== undefined) {
    headers.set('Content-Type', 'application/json')
    body = JSON.stringify(options.body)
  }

  try {
    return await fetch(path, {
      method,
      headers,
      body,
      credentials: 'same-origin',
      signal: options.signal ?? null,
    })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }
    throw new NetworkError({ cause: error })
  }
}

async function parseResponse(response: Response): Promise<unknown> {
  const body = await readJson(response)

  if (response.ok) {
    return body
  }

  const message =
    isRecord(body) && typeof body['message'] === 'string' ? body['message'] : response.statusText

  if (response.status === 422) {
    throw new ValidationError(message, readFieldErrors(body), body)
  }

  throw new ApiError(response.status, message, body)
}

async function readJson(response: Response): Promise<unknown> {
  const text = await response.text()
  if (text === '') {
    return null
  }
  try {
    return JSON.parse(text) as unknown
  } catch {
    return text
  }
}

function readFieldErrors(body: unknown): FieldErrors {
  if (!isRecord(body) || !isRecord(body['errors'])) {
    return {}
  }

  const errors: Record<string, readonly string[]> = {}
  for (const [field, messages] of Object.entries(body['errors'])) {
    if (isStringArray(messages)) {
      errors[field] = messages
    }
  }
  return errors
}
