import {
  readBoolean,
  readList,
  readNullable,
  readNumber,
  readOneOf,
  readRecord,
  readString,
} from '@/shared/api/parse'
import { QUESTION_TYPES } from '@/shared/ielts/questionTypes'
import { WRITING_CRITERIA } from '@/shared/ielts/writingCriteria'
import { type Module, type OptionResource, type WordLimitResource } from '@/types/api/generated'

/* Readers for the IELTS pieces several API payloads share. */

export const readQuestionType = readOneOf(QUESTION_TYPES)

export const readWritingCriterion = readOneOf(WRITING_CRITERIA)

export const readModule = readOneOf<Module>(['academic', 'general_training'])

export function readOption(value: unknown, path: string): OptionResource {
  const option = readRecord(value, path)
  return {
    label: readString(option['label'], `${path}.label`),
    text: readString(option['text'], `${path}.text`),
  }
}

export const readOptions = readNullable(readList(readOption))

export function readWordLimit(value: unknown, path: string): WordLimitResource {
  const limit = readRecord(value, path)
  return {
    maxWords: readNumber(limit['maxWords'], `${path}.maxWords`),
    allowsNumber: readBoolean(limit['allowsNumber'], `${path}.allowsNumber`),
  }
}
