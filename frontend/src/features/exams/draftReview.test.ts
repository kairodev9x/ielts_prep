import { describe, expect, it } from 'vitest'
import {
	allQuestions,
	answerChoices,
	publishCheck,
	publishProblems,
	readPublishCheck,
	remainingQuestions,
	withGroup,
	withQuestion,
	withSection,
} from '@/features/exams/draftReview'
import { wordLimitText } from '@/shared/ielts/wordLimit'
import {
	groupFixture,
	questionFixture,
	readingDraftFixture,
	sectionFixture,
} from '@/test/examFixtures'

describe('publishCheck / publishProblems', () => {
	it('finds nothing wrong with 40 answered questions', () => {
		const check = publishCheck(readingDraftFixture())

		expect(check).toEqual({
			questionCount: 40,
			questionsWithoutAnswer: [],
			emptyPassages: [],
			emptyGroups: [],
		})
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

describe('empty passages and groups (US-12 AC8)', () => {
	const version = readingDraftFixture()
	const [first, second] = version.sections
	if (first === undefined || second === undefined) throw new Error('Fixture changed')
	const withEmpty = {
		...version,
		sections: [
			{ ...first, groups: [...first.groups, groupFixture({ id: 99, position: 2, questions: [] })] },
			second,
			sectionFixture({ id: 3, position: 3, groups: [groupFixture({ id: 98, questions: [] })] }),
			sectionFixture({ id: 4, position: 4, groups: [] }),
		],
	}

	it('finds passages and groups without questions', () => {
		const check = publishCheck(withEmpty)

		expect(check.emptyPassages).toEqual([3, 4])
		expect(check.emptyGroups).toEqual([
			{ passage: 1, group: 2 },
			{ passage: 3, group: 1 },
		])
		expect(publishProblems(check)).toEqual([
			'Đề có 26 câu, cần đúng 40 câu.',
			'Passage chưa có câu hỏi nào: Passage 3, Passage 4.',
			'Nhóm câu chưa có câu nào: Passage 1 – nhóm 2, Passage 3 – nhóm 1.',
		])
	})

	it('counts the questions that can still be added', () => {
		expect(remainingQuestions(readingDraftFixture())).toBe(0)
		expect(remainingQuestions(withEmpty)).toBe(14)
	})
})

describe('readPublishCheck', () => {
	it("reads the server's details", () => {
		expect(
			readPublishCheck({
				questionCount: 39,
				requiredQuestionCount: 40,
				questionsWithoutAnswer: [2, 7],
				emptyPassages: [3],
				emptyGroups: [{ passage: 2, group: 4 }],
			}),
		).toEqual({
			questionCount: 39,
			questionsWithoutAnswer: [2, 7],
			emptyPassages: [3],
			emptyGroups: [{ passage: 2, group: 4 }],
		})
	})

	it('treats missing or malformed lists as empty and refuses details without a count', () => {
		expect(
			readPublishCheck({ questionCount: 40, questionsWithoutAnswer: [1, 'x'], emptyGroups: [{}] }),
		).toEqual({
			questionCount: 40,
			questionsWithoutAnswer: [1],
			emptyPassages: [],
			emptyGroups: [],
		})
		expect(readPublishCheck({ questionsWithoutAnswer: [] })).toBeNull()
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
