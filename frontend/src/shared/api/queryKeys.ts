/** All TanStack Query keys, so invalidation never relies on hand-typed arrays. */
export const queryKeys = {
	currentLearner: ['auth', 'current-learner'] as const,
	imports: ['imports'] as const,
	examVersion: (id: number) => ['exam-versions', id] as const,
	exams: ['exams'] as const,
	/** Under `exams`, so invalidating the library refreshes both lists. */
	archivedExams: ['exams', 'archived'] as const,
	attemptsInProgress: ['attempts', 'in-progress'] as const,
	attempt: (id: number) => ['attempts', id] as const,
	/** Every filtered list of S-32 sits under this key. */
	attemptHistory: ['attempts', 'history'] as const,
	attemptHistoryPage: (examId: number | null, mode: string | null) =>
		['attempts', 'history', examId, mode] as const,
	mastery: ['stats', 'mastery'] as const,
	readingBands: ['stats', 'reading-bands'] as const,
	recommendations: ['stats', 'recommendations'] as const,
	writingCriteria: ['stats', 'writing-criteria'] as const,
	writingBands: ['stats', 'writing-bands'] as const,
	writingSubmissions: ['writing-submissions'] as const,
	writingSubmission: (id: number) => ['writing-submissions', id] as const,
	attemptResult: (id: number) => ['attempts', id, 'result'] as const,
}
