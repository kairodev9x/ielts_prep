import { apiRequest, unwrapData } from '@/shared/api/client'
import {
  readBoolean,
  readList,
  readNullable,
  readNumber,
  readOneOf,
  readRecord,
  readString,
} from '@/shared/api/parse'
import { readWritingCriterion } from '@/shared/ielts/readers'
import {
  type CriterionMastery,
  type CriterionOverview,
  type CriterionScore,
  type WritingBandPoint,
  type WritingIssue,
  type WritingSubmission,
  type WritingSubmissionSummary,
} from '@/types/api/writing'

export interface SubmitEssayInput {
  prompt: string
  essay: string
}

export async function submitEssay(input: SubmitEssayInput): Promise<WritingSubmission> {
  const body = await apiRequest('/api/writing-submissions', { method: 'POST', body: input })
  return readSubmission(unwrapData(body), 'data')
}

export async function fetchWritingSubmissions(): Promise<WritingSubmissionSummary[]> {
  return readList(readSummary)(unwrapData(await apiRequest('/api/writing-submissions')), 'data')
}

export async function fetchWritingSubmission(id: number): Promise<WritingSubmission> {
  return readSubmission(
    unwrapData(await apiRequest(`/api/writing-submissions/${String(id)}`)),
    'data',
  )
}

export async function retryGrading(id: number): Promise<WritingSubmission> {
  const body = await apiRequest(`/api/writing-submissions/${String(id)}/retry`, { method: 'POST' })
  return readSubmission(unwrapData(body), 'data')
}

export async function fetchWritingCriteria(): Promise<CriterionOverview> {
  const data = readRecord(unwrapData(await apiRequest('/api/stats/writing-criteria')), 'data')
  return {
    criteria: readList(readCriterionMastery)(data['criteria'], 'data.criteria'),
    window: readNumber(data['window'], 'data.window'),
    minEssays: readNumber(data['minEssays'], 'data.minEssays'),
    gap: readNumber(data['gap'], 'data.gap'),
  }
}

export async function fetchWritingBands(): Promise<WritingBandPoint[]> {
  return readList(readBandPoint)(unwrapData(await apiRequest('/api/stats/writing-bands')), 'data')
}

const readStatus = readOneOf(['submitted', 'grading', 'graded', 'failed'] as const)
const readFailure = readOneOf(['invalid_ai_response', 'grading_error'] as const)

function readIssue(value: unknown, path: string): WritingIssue {
  const issue = readRecord(value, path)
  return {
    excerpt: readString(issue['excerpt'], `${path}.excerpt`),
    suggestion: readString(issue['suggestion'], `${path}.suggestion`),
    explanation: readString(issue['explanation'], `${path}.explanation`),
  }
}

function readCriterionScore(value: unknown, path: string): CriterionScore {
  const score = readRecord(value, path)
  return {
    criterion: readWritingCriterion(score['criterion'], `${path}.criterion`),
    band: readNumber(score['band'], `${path}.band`),
    feedback: readString(score['feedback'], `${path}.feedback`),
    issues: readList(readIssue)(score['issues'], `${path}.issues`),
  }
}

function readSubmission(value: unknown, path: string): WritingSubmission {
  const submission = readRecord(value, path)
  return {
    id: readNumber(submission['id'], `${path}.id`),
    prompt: readString(submission['prompt'], `${path}.prompt`),
    essay: readString(submission['essay'], `${path}.essay`),
    wordCount: readNumber(submission['wordCount'], `${path}.wordCount`),
    status: readStatus(submission['status'], `${path}.status`),
    overallBand: readNullable(readNumber)(submission['overallBand'], `${path}.overallBand`),
    criteria: readNullable(readList(readCriterionScore))(
      submission['criteria'],
      `${path}.criteria`,
    ),
    failureCode: readNullable(readFailure)(submission['failureCode'], `${path}.failureCode`),
    submittedAt: readString(submission['submittedAt'], `${path}.submittedAt`),
    gradedAt: readNullable(readString)(submission['gradedAt'], `${path}.gradedAt`),
  }
}

function readSummary(value: unknown, path: string): WritingSubmissionSummary {
  const summary = readRecord(value, path)
  return {
    id: readNumber(summary['id'], `${path}.id`),
    prompt: readString(summary['prompt'], `${path}.prompt`),
    wordCount: readNumber(summary['wordCount'], `${path}.wordCount`),
    status: readStatus(summary['status'], `${path}.status`),
    overallBand: readNullable(readNumber)(summary['overallBand'], `${path}.overallBand`),
    submittedAt: readString(summary['submittedAt'], `${path}.submittedAt`),
  }
}

function readCriterionMastery(value: unknown, path: string): CriterionMastery {
  const item = readRecord(value, path)
  return {
    criterion: readWritingCriterion(item['criterion'], `${path}.criterion`),
    averageBand: readNullable(readNumber)(item['averageBand'], `${path}.averageBand`),
    sampleSize: readNumber(item['sampleSize'], `${path}.sampleSize`),
    isWeakness: readBoolean(item['isWeakness'], `${path}.isWeakness`),
  }
}

function readBandPoint(value: unknown, path: string): WritingBandPoint {
  const point = readRecord(value, path)
  return {
    submissionId: readNumber(point['submissionId'], `${path}.submissionId`),
    band: readNumber(point['band'], `${path}.band`),
    gradedAt: readString(point['gradedAt'], `${path}.gradedAt`),
  }
}
