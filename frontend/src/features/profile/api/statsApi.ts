import { apiRequest, unwrapData } from '@/shared/api/client'
import {
  readBoolean,
  readList,
  readNullable,
  readNumber,
  readRecord,
  readString,
} from '@/shared/api/parse'
import { readQuestionType } from '@/shared/ielts/readers'
import { type BandPoint, type MasteryOverview, type QuestionTypeMastery } from '@/types/api/stats'

export async function fetchMastery(): Promise<MasteryOverview> {
  return readOverview(unwrapData(await apiRequest('/api/stats/mastery')), 'data')
}

export async function fetchReadingBands(): Promise<BandPoint[]> {
  return readList(readBandPoint)(unwrapData(await apiRequest('/api/stats/reading-bands')), 'data')
}

function readTypeMastery(value: unknown, path: string): QuestionTypeMastery {
  const item = readRecord(value, path)
  return {
    questionType: readQuestionType(item['questionType'], `${path}.questionType`),
    mastery: readNullable(readNumber)(item['mastery'], `${path}.mastery`),
    sampleSize: readNumber(item['sampleSize'], `${path}.sampleSize`),
    hasEnoughData: readBoolean(item['hasEnoughData'], `${path}.hasEnoughData`),
    isWeakness: readBoolean(item['isWeakness'], `${path}.isWeakness`),
  }
}

function readOverview(value: unknown, path: string): MasteryOverview {
  const overview = readRecord(value, path)
  return {
    questionTypes: readList(readTypeMastery)(overview['questionTypes'], `${path}.questionTypes`),
    weaknesses: readList(readTypeMastery)(overview['weaknesses'], `${path}.weaknesses`),
    window: readNumber(overview['window'], `${path}.window`),
    minSampleSize: readNumber(overview['minSampleSize'], `${path}.minSampleSize`),
    weaknessBelow: readNumber(overview['weaknessBelow'], `${path}.weaknessBelow`),
  }
}

function readBandPoint(value: unknown, path: string): BandPoint {
  const point = readRecord(value, path)
  return {
    attemptId: readNumber(point['attemptId'], `${path}.attemptId`),
    examVersionId: readNumber(point['examVersionId'], `${path}.examVersionId`),
    band: readNumber(point['band'], `${path}.band`),
    rawScore: readNumber(point['rawScore'], `${path}.rawScore`),
    scoredAt: readString(point['scoredAt'], `${path}.scoredAt`),
  }
}
