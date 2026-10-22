import { type ImportJob } from '@/types/api/imports'

/** An import as the API returns it; override what the test is about. */
export function importJobFixture(overrides: Partial<ImportJob> = {}): ImportJob {
  return {
    id: 1,
    title: 'Cambridge 18 – Test 1',
    module: 'academic',
    status: 'succeeded',
    fileName: 'cambridge-18.pdf',
    questionPages: { from: 18, to: 31 },
    answerPages: { from: 130, to: 131 },
    failureCode: null,
    examVersionId: 12,
    inputTokens: 48_000,
    outputTokens: 9_500,
    createdAt: '2026-10-22T09:30:00+00:00',
    ...overrides,
  }
}
