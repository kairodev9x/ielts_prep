import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
	type BlankExamInput,
	createNewVersion,
	fetchExams,
	fetchExamVersion,
	type PassageInput,
	publishExamVersion,
	type QuestionGroupInput,
	type QuestionInput,
	reviseQuestion,
	reviseQuestionGroup,
	revisePassage,
	startBlankExam,
} from '@/features/exams/api/examsApi'
import { withGroup, withQuestion, withSection } from '@/features/exams/draftReview'
import { queryKeys } from '@/shared/api/queryKeys'
import { type ExamVersion } from '@/types/api/exams'

export function useExams() {
	return useQuery({ queryKey: queryKeys.exams, queryFn: fetchExams })
}

export function examVersionQuery(id: number) {
	return queryOptions({
		queryKey: queryKeys.examVersion(id),
		queryFn: () => fetchExamVersion(id),
	})
}

export function useExamVersion(id: number) {
	return useQuery(examVersionQuery(id))
}

/**
 * A save answers with the saved block; it replaces that block in the cached version,
 * so blocks the learner is still editing keep their unsaved input.
 */
function useUpdateCachedVersion(versionId: number) {
	const queryClient = useQueryClient()
	return (update: (version: ExamVersion) => ExamVersion) => {
		queryClient.setQueryData<ExamVersion>(queryKeys.examVersion(versionId), (version) =>
			version === undefined ? version : update(version),
		)
	}
}

export function useRevisePassage(versionId: number, sectionId: number) {
	const updateCache = useUpdateCachedVersion(versionId)
	return useMutation({
		mutationFn: (input: PassageInput) => revisePassage(sectionId, input),
		onSuccess: (section) => {
			updateCache((version) => withSection(version, section))
		},
	})
}

export function useReviseQuestionGroup(versionId: number, groupId: number) {
	const updateCache = useUpdateCachedVersion(versionId)
	return useMutation({
		mutationFn: (input: QuestionGroupInput) => reviseQuestionGroup(groupId, input),
		onSuccess: (group) => {
			updateCache((version) => withGroup(version, group))
		},
	})
}

export function useReviseQuestion(versionId: number, questionId: number) {
	const updateCache = useUpdateCachedVersion(versionId)
	return useMutation({
		mutationFn: (input: QuestionInput) => reviseQuestion(questionId, input),
		onSuccess: (question) => {
			updateCache((version) => withQuestion(version, question))
		},
	})
}

export function usePublishExamVersion(versionId: number) {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: () => publishExamVersion(versionId),
		onSuccess: (version) => {
			queryClient.setQueryData(queryKeys.examVersion(version.id), version)
			void queryClient.invalidateQueries({ queryKey: queryKeys.exams })
		},
	})
}

export function useCreateNewVersion(versionId: number) {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: () => createNewVersion(versionId),
		onSuccess: (draft) => {
			queryClient.setQueryData(queryKeys.examVersion(draft.id), draft)
			void queryClient.invalidateQueries({ queryKey: queryKeys.exams })
		},
	})
}

export function useStartBlankExam() {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: (input: BlankExamInput) => startBlankExam(input),
		onSuccess: (draft) => {
			queryClient.setQueryData(queryKeys.examVersion(draft.id), draft)
			void queryClient.invalidateQueries({ queryKey: queryKeys.exams })
		},
	})
}
