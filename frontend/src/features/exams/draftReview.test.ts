import { describe, expect, it } from 'vitest'
import {
  allQuestions,
  answerChoices,
  publishCheck,
  publishProblems,
  withGroup,
  withQuestion,
  withSection,
} from '@/features/exams/draftReview'
import { wordLimitText } from '@/shared/ielts/wordLimit'
import { groupFixture, questionFixture, readingDraftFixture } from '@/test/examFixtures'

describe('publishCheck / publishProblems', () => {
  it('finds nothing wrong with 40 answered questions', () => {
    const check = publishCheck(readingDraftFixture())

    expect(check).toEqual({ questionCount: 40, questionsWithoutAnswer: [] })
    expect(publishProblems(check)).toEqual([])
  })

  it('lists a wrong question count and every question without an answer', () => {
    const version = withQuestion(
      withQuestion(
        readingDraftFixture(),
        questionFixture({ id: 7, number: 7, acceptedAnswers: [] }),
      ),
      questionFixture({ id: 2, number: 2, acceptedAnswers: [] }),
    )
    const check = publishCheck({
      ...version,
      sections: version.sections.slice(0, 2),
    })

    expect(publishProblems(check)).toEqual([
      'Đề có 26 câu, cần đúng 40 câu.',
      'Câu chưa có đáp án: 2, 7.',
    ])
  })
})

describe('answerChoices', () => {
  it('offers TRUE / FALSE / NOT GIVEN and YES / NO / NOT GIVEN', () => {
    const group = groupFixture()
    expect(answerChoices('true_false_not_given', group, questionFixture())).toEqual([
      'TRUE',
      'FALSE',
      'NOT GIVEN',
    ])
    expect(answerChoices('yes_no_not_given', group, questionFixture())).toEqual([
      'YES',
      'NO',
      'NOT GIVEN',
    ])
  })

  it('offers the option letters, the question’s own before the group’s', () => {
    const group = groupFixture({
      options: [
        { label: 'i', text: 'Heading' },
        { label: 'ii', text: 'Other' },
      ],
    })
    expect(answerChoices('matching_headings', group, questionFixture())).toEqual(['i', 'ii'])
    expect(
      answerChoices(
        'multiple_choice',
        group,
        questionFixture({ options: [{ label: 'A', text: 'x' }] }),
      ),
    ).toEqual(['A'])
  })

  it('is null for typed answers', () => {
    expect(answerChoices('sentence_completion', groupFixture(), questionFixture())).toBeNull()
  })
})

describe('with… (cache after a save)', () => {
  it('replaces only the saved block', () => {
    const version = readingDraftFixture()
    const [first, second] = version.sections
    const firstGroup = first?.groups[0]
    if (second === undefined || firstGroup === undefined) throw new Error('Fixture changed')

    const passage = withSection(version, { ...second, passage: 'New text.' })
    expect(passage.sections.map((section) => section.passage)).toEqual([
      'Text of passage 1.',
      'New text.',
      'Text of passage 3.',
    ])

    const group = withGroup(version, { ...firstGroup, instruction: 'New.' })
    expect(group.sections[0]?.groups[0]?.instruction).toBe('New.')
    expect(group.sections[1]?.groups[0]?.instruction).toBe(
      version.sections[1]?.groups[0]?.instruction,
    )

    const question = withQuestion(
      version,
      questionFixture({ id: 15, number: 15, prompt: 'Changed.' }),
    )
    expect(allQuestions(question).filter((item) => item.prompt === 'Changed.')).toHaveLength(1)
    expect(allQuestions(question)).toHaveLength(40)
  })
})

describe('wordLimitText', () => {
  it.each([
    [null, 'Không có giới hạn từ.'],
    [{ maxWords: 2, allowsNumber: false }, 'Tối đa 2 từ.'],
    [{ maxWords: 3, allowsNumber: true }, 'Tối đa 3 từ và/hoặc một số.'],
  ])('%j → %s', (limit, text) => {
    expect(wordLimitText(limit)).toBe(text)
  })
})
