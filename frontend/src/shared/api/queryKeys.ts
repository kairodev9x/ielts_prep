/** All TanStack Query keys, so invalidation never relies on hand-typed arrays. */
export const queryKeys = {
  currentLearner: ['auth', 'current-learner'] as const,
  imports: ['imports'] as const,
  examVersion: (id: number) => ['exam-versions', id] as const,
}
