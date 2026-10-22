/** All TanStack Query keys, so invalidation never relies on hand-typed arrays. */
export const queryKeys = {
  currentLearner: ['auth', 'current-learner'] as const,
  imports: ['imports'] as const,
  examVersion: (id: number) => ['exam-versions', id] as const,
  exams: ['exams'] as const,
  attempt: (id: number) => ['attempts', id] as const,
  attemptResult: (id: number) => ['attempts', id, 'result'] as const,
}
