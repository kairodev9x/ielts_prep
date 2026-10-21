import { QueryClient } from '@tanstack/react-query'
import { ApiError } from '@/shared/api/errors'

const MAX_RETRIES = 2

/** Retry network and server failures; a 4xx answer will not change by asking again. */
export function createQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: {
        retry: (failureCount, error) =>
          !(error instanceof ApiError && error.status < 500) && failureCount < MAX_RETRIES,
      },
      mutations: {
        retry: false,
      },
    },
  })
}
