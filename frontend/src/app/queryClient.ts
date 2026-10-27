import { MutationCache, QueryCache, QueryClient } from '@tanstack/react-query'
import { ApiError } from '@/shared/api/errors'
import { queryKeys } from '@/shared/api/queryKeys'

const MAX_RETRIES = 2

/**
 * Retry network and server failures; a 4xx answer will not change by asking again.
 * A 401 anywhere means the session ended: the learner is marked logged out, and the
 * route guard sends them to log in and back (SPEC US-01 AC3).
 */
export function createQueryClient(): QueryClient {
  const client: QueryClient = new QueryClient({
    queryCache: new QueryCache({ onError: endSessionOn }),
    mutationCache: new MutationCache({ onError: endSessionOn }),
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

  function endSessionOn(error: unknown) {
    if (error instanceof ApiError && error.status === 401) {
      client.setQueryData(queryKeys.currentLearner, null)
    }
  }

  return client
}
