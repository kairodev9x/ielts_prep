import { QUESTION_TYPES } from '@/features/exams/questionTypes'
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
import {
  type ExamVersion,
  type Option,
  type Question,
  type QuestionGroup,
  type QuestionType,
  type Section,
  type WordLimit,
} from '@/types/api/exams'

export interface PassageInput {
  title: string | null
  passage: string | null
}

export interface QuestionGroupInput {
  questionType: QuestionType
  instruction: string
  options: Option[] | null
}

export interface QuestionInput {
  prompt: string | null
  options: Option[] | null
  /** Empty clears the answer. */
  acceptedAnswers: string[]
}

export async function fetchExamVersion(id: number): Promise<ExamVersion> {
  return readExamVersion(unwrapData(await apiRequest(`/api/exam-versions/${String(id)}`)), 'data')
}

export async function revisePassage(sectionId: number, input: PassageInput): Promise<Section> {
  const body = await apiRequest(`/api/sections/${String(sectionId)}`, {
    method: 'PUT',
    body: input,
  })
  return readSection(unwrapData(body), 'data')
}

export async function reviseQuestionGroup(
  groupId: number,
  input: QuestionGroupInput,
): Promise<QuestionGroup> {
  const body = await apiRequest(`/api/question-groups/${String(groupId)}`, {
    method: 'PUT',
    body: input,
  })
  return readQuestionGroup(unwrapData(body), 'data')
}

export async function reviseQuestion(questionId: number, input: QuestionInput): Promise<Question> {
  const body = await apiRequest(`/api/questions/${String(questionId)}`, {
    method: 'PUT',
    body: input,
  })
  return readQuestion(unwrapData(body), 'data')
}

export async function publishExamVersion(id: number): Promise<ExamVersion> {
  const body = await apiRequest(`/api/exam-versions/${String(id)}/publish`, { method: 'POST' })
  return readExamVersion(unwrapData(body), 'data')
}

/** The new draft, or the draft the exam already has (SPEC US-12 AC6). */
export async function createNewVersion(id: number): Promise<ExamVersion> {
  const body = await apiRequest(`/api/exam-versions/${String(id)}/new-version`, { method: 'POST' })
  return readExamVersion(unwrapData(body), 'data')
}

function readOption(value: unknown, path: string): Option {
  const option = readRecord(value, path)
  return {
    label: readString(option['label'], `${path}.label`),
    text: readString(option['text'], `${path}.text`),
  }
}

const readOptions = readNullable(readList(readOption))

function readWordLimit(value: unknown, path: string): WordLimit {
  const limit = readRecord(value, path)
  return {
    maxWords: readNumber(limit['maxWords'], `${path}.maxWords`),
    allowsNumber: readBoolean(limit['allowsNumber'], `${path}.allowsNumber`),
  }
}

function readQuestion(value: unknown, path: string): Question {
  const question = readRecord(value, path)
  return {
    id: readNumber(question['id'], `${path}.id`),
    number: readNumber(question['number'], `${path}.number`),
    prompt: readNullable(readString)(question['prompt'], `${path}.prompt`),
    options: readOptions(question['options'], `${path}.options`),
    acceptedAnswers: readList(readString)(question['acceptedAnswers'], `${path}.acceptedAnswers`),
  }
}

function readQuestionGroup(value: unknown, path: string): QuestionGroup {
  const group = readRecord(value, path)
  return {
    id: readNumber(group['id'], `${path}.id`),
    position: readNumber(group['position'], `${path}.position`),
    questionType: readOneOf(QUESTION_TYPES)(group['questionType'], `${path}.questionType`),
    instruction: readString(group['instruction'], `${path}.instruction`),
    options: readOptions(group['options'], `${path}.options`),
    wordLimit: readNullable(readWordLimit)(group['wordLimit'], `${path}.wordLimit`),
    questions: readList(readQuestion)(group['questions'], `${path}.questions`),
  }
}

function readSection(value: unknown, path: string): Section {
  const section = readRecord(value, path)
  return {
    id: readNumber(section['id'], `${path}.id`),
    position: readNumber(section['position'], `${path}.position`),
    title: readNullable(readString)(section['title'], `${path}.title`),
    passage: readNullable(readString)(section['passage'], `${path}.passage`),
    groups: readList(readQuestionGroup)(section['groups'], `${path}.groups`),
  }
}

function readExamVersion(value: unknown, path: string): ExamVersion {
  const version = readRecord(value, path)
  return {
    id: readNumber(version['id'], `${path}.id`),
    examId: readNumber(version['examId'], `${path}.examId`),
    number: readNumber(version['number'], `${path}.number`),
    state: readOneOf(['draft', 'published'] as const)(version['state'], `${path}.state`),
    publishedAt: readNullable(readString)(version['publishedAt'], `${path}.publishedAt`),
    title: readString(version['title'], `${path}.title`),
    module: readOneOf(['academic', 'general_training'] as const)(
      version['module'],
      `${path}.module`,
    ),
    skill: readOneOf(['reading', 'listening', 'writing', 'speaking'] as const)(
      version['skill'],
      `${path}.skill`,
    ),
    sections: readList(readSection)(version['sections'], `${path}.sections`),
  }
}
