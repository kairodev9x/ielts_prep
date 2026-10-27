import { describe, expect, it } from 'vitest'
import { highlightedWeaknesses, importsToShow } from '@/features/home/homeLogic'
import { importJobFixture } from '@/test/importFixtures'
import { type QuestionTypeMastery } from '@/types/api/stats'

const now = Date.parse('2026-10-27T12:00:00Z')

describe('importsToShow', () => {
  it('keeps running imports and those from the last day', () => {
    const running = importJobFixture({
      id: 1,
      status: 'extracting',
      createdAt: '2026-10-20T12:00:00Z',
    })
    const recent = importJobFixture({
      id: 2,
      status: 'succeeded',
      createdAt: '2026-10-27T08:00:00Z',
    })
    const old = importJobFixture({ id: 3, status: 'succeeded', createdAt: '2026-10-25T08:00:00Z' })

    expect(importsToShow([running, recent, old], now).map((item) => item.id)).toEqual([1, 2])
  })
})

describe('highlightedWeaknesses', () => {
  function weak(
    questionType: QuestionTypeMastery['questionType'],
    mastery: number,
  ): QuestionTypeMastery {
    return { questionType, mastery, sampleSize: 20, hasEnoughData: true, isWeakness: true }
  }

  it('takes at most 3, Reading before Writing', () => {
    const reading = {
      questionTypes: [],
      weaknesses: [weak('short_answer', 0.3), weak('matching_headings', 0.45)],
      window: 20,
      minSampleSize: 8,
      weaknessBelow: 0.6,
    }
    const writing = {
      criteria: [
        {
          criterion: 'grammatical_range' as const,
          averageBand: 5.5,
          sampleSize: 4,
          isWeakness: true,
        },
        {
          criterion: 'lexical_resource' as const,
          averageBand: 5.5,
          sampleSize: 4,
          isWeakness: true,
        },
        { criterion: 'task_response' as const, averageBand: 7, sampleSize: 4, isWeakness: false },
      ],
      window: 5,
      minEssays: 3,
      gap: 0.5,
    }

    expect(highlightedWeaknesses(reading, writing)).toEqual([
      {
        key: 'reading-short_answer',
        label: 'Short answer',
        detail: 'Reading · đúng 30% trên 20 câu gần nhất',
      },
      {
        key: 'reading-matching_headings',
        label: 'Matching headings',
        detail: 'Reading · đúng 45% trên 20 câu gần nhất',
      },
      {
        key: 'writing-grammatical_range',
        label: 'Grammatical Range & Accuracy',
        detail: 'Writing · band trung bình 5.5',
      },
    ])
  })

  it('is empty while nothing is known', () => {
    expect(highlightedWeaknesses(undefined, undefined)).toEqual([])
  })
})
