import { vi } from 'vitest'

export interface MockResponse {
  status?: number
  body?: unknown
  /** Runs when the route is hit, e.g. to set a cookie like the real server would. */
  sideEffect?: () => void
}

export interface RecordedRequest {
  method: string
  path: string
  headers: Headers
  body: unknown
}

type RouteKey = `${'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'} ${string}`

/**
 * Replace global fetch with a router keyed by "METHOD /path".
 * An array answers successive calls in order; the last answer repeats.
 * Unknown routes fail the test loudly.
 */
export function mockFetch(routes: Partial<Record<RouteKey, MockResponse | MockResponse[]>>) {
  const requests: RecordedRequest[] = []
  const callCounts = new Map<string, number>()

  const fetchMock = vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
    const method = (init?.method ?? 'GET').toUpperCase()
    const path =
      typeof input === 'string' ? input : input instanceof URL ? input.pathname : input.url
    const key = `${method} ${path}`
    const rawBody = init?.body
    requests.push({
      method,
      path,
      headers: new Headers(init?.headers),
      body:
        typeof rawBody === 'string'
          ? (JSON.parse(rawBody) as unknown)
          : rawBody instanceof FormData
            ? rawBody
            : undefined,
    })

    const route = routes[key as RouteKey]
    if (route === undefined) {
      return Promise.reject(new Error(`Unexpected request: ${key}`))
    }

    const count = callCounts.get(key) ?? 0
    callCounts.set(key, count + 1)
    const answer = Array.isArray(route) ? (route[Math.min(count, route.length - 1)] ?? {}) : route

    answer.sideEffect?.()
    const status = answer.status ?? 200
    const payload = answer.body === undefined || status === 204 ? null : JSON.stringify(answer.body)

    return Promise.resolve(
      new Response(payload, { status, headers: { 'Content-Type': 'application/json' } }),
    )
  })

  vi.stubGlobal('fetch', fetchMock)

  return { fetchMock, requests }
}

/** What the real /sanctum/csrf-cookie route does. */
export const csrfCookieRoute: MockResponse = {
  status: 204,
  sideEffect: () => {
    document.cookie = 'XSRF-TOKEN=test-xsrf-token; path=/'
  },
}

export const learnerFixture = { id: 1, name: 'Do Nguyen', email: 'do@example.com' } as const
