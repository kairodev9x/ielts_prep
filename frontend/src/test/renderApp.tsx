import { QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { createQueryClient } from '@/app/queryClient'
import { routes } from '@/app/routes'

/**
 * Render the real route tree at a given URL, with a fresh query cache.
 * Retries are off so failing requests surface immediately.
 */
export function renderApp(
  initialPath = '/',
  /** e.g. `{ advanceTimers: vi.advanceTimersByTime }` for tests on fake timers. */
  userOptions: Parameters<typeof userEvent.setup>[0] = {},
) {
  const queryClient = createQueryClient()
  queryClient.setDefaultOptions({ queries: { retry: false }, mutations: { retry: false } })
  const router = createMemoryRouter(routes, { initialEntries: [initialPath] })

  const user = userEvent.setup(userOptions)
  const utils = render(
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )

  return { ...utils, user, router, queryClient }
}
