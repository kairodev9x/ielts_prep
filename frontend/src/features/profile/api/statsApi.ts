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
import {
	type BandPoint,
	type MasteryOverview,
	type PracticeRecommendation,
	type QuestionTypeMastery,
	type RecommendedPassage,
} from '@/types/api/stats'

export async function fetchMastery(): Promise<MasteryOverview> {
	return readOverview(unwrapData(await apiRequest('/api/stats/mastery')), 'data')
}

export async function fetchReadingBands(): Promise<BandPoint[]> {
	return readList(readBandPoint)(unwrapData(await apiRequest('/api/stats/reading-bands')), 'data')
}

export async function fetchRecommendations(): Promise<PracticeRecommendation[]> {
	return readList(readRecommendation)(unwrapData(await apiRequest('/api/recommendations')), 'data')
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

function readRecommendation(value: unknown, path: string): PracticeRecommendation {
	const recommendation = readRecord(value, path)
	return {
		questionType: readQuestionType(recommendation['questionType'], `${path}.questionType`),
		mastery: readNumber(recommendation['mastery'], `${path}.mastery`),
		sampleSize: readNumber(recommendation['sampleSize'], `${path}.sampleSize`),
		passages: readList(readRecommendedPassage)(recommendation['passages'], `${path}.passages`),
	}
}

function readRecommendedPassage(value: unknown, path: string): RecommendedPassage {
	const passage = readRecord(value, path)
	return {
		examId: readNumber(passage['examId'], `${path}.examId`),
		examTitle: readString(passage['examTitle'], `${path}.examTitle`),
		examVersionId: readNumber(passage['examVersionId'], `${path}.examVersionId`),
		sectionId: readNumber(passage['sectionId'], `${path}.sectionId`),
		position: readNumber(passage['position'], `${path}.position`),
		title: readNullable(readString)(passage['title'], `${path}.title`),
		questionCount: readNumber(passage['questionCount'], `${path}.questionCount`),
		lastPractisedAt: readNullable(readString)(
			passage['lastPractisedAt'],
			`${path}.lastPractisedAt`,
		),
	}
}
