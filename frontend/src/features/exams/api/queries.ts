import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
	addQuestion,
	addQuestionGroup,
	archiveExam,
	type BlankExamInput,
	createNewVersion,
	fetchExams,
	fetchExamVersion,
	type NewQuestionGroupInput,
	type PassageInput,
	publishExamVersion,
	type QuestionGroupInput,
	type QuestionInput,
	removeQuestion,
	removeQuestionGroup,
	renameExam,
	restoreExam,
	reviseQuestion,
	reviseQuestionGroup,
	revisePassage,
	startBlankExam,
} from '@/features/exams/api/examsApi'
import { withGroup, withQuestion, withSection } from '@/features/exams/draftReview'
import { queryKeys } from '@/shared/api/queryKeys'
import { type ExamVersion } from '@/types/api/exams'

export function useExams() {
	return useQuery({ queryKey: queryKeys.exams, queryFn: () => fetchExams() })
}

/** SPEC US-22 AC2: read with the library, so its count shows without opening it. */
export function useArchivedExams() {
	return useQuery({ queryKey: queryKeys.archivedExams, queryFn: () => fetchExams(true) })
}

export function useRenameExam(examId: number) {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: (title: string) => renameExam(examId, title),
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: queryKeys.exams })
			void queryClient.invalidateQueries({ queryKey: queryKeys.recommendations })
		},
	})
}

/** Archiving changes what practice suggests (SPEC US-22 AC1), so suggestions are read again. */
function useLibraryChange(change: (examId: number) => Promise<void>, examId: number) {
	const queryClient = useQueryClient()
	return useMutation({
		mutationFn: () => change(examId),
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: queryKeys.exams })
			void queryClient.invalidateQueries({ queryKey: queryKeys.recommendations })
		},
	})
}

export function useArchiveExam(examId: number) {
	return useLibraryChange(archiveExam, examId)
}

export function useRestoreExam(examId: number) {
	return useLibraryChange(restoreExam, examId)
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

/** A structure change renumbers questions, so the whole cached draft is replaced. */
function useReplaceCachedVersion() {
	const queryClient = useQueryClient()
	return (version: ExamVersion) => {
		queryClient.setQueryData(queryKeys.examVersion(version.id), version)
	}
}

export function useAddQuestionGroup(sectionId: number) {
	const replaceCache = useReplaceCachedVersion()
	return useMutation({
		mutationFn: (input: NewQuestionGroupInput) => addQuestionGroup(sectionId, input),
		onSuccess: replaceCache,
	})
}

export function useAddQuestion(groupId: number) {
	const replaceCache = useReplaceCachedVersion()
	return useMutation({ mutationFn: () => addQuestion(groupId), onSuccess: replaceCache })
}

export function useRemoveQuestionGroup(groupId: number) {
	const replaceCache = useReplaceCachedVersion()
	return useMutation({ mutationFn: () => removeQuestionGroup(groupId), onSuccess: replaceCache })
}

export function useRemoveQuestion(questionId: number) {
	const replaceCache = useReplaceCachedVersion()
	return useMutation({ mutationFn: () => removeQuestion(questionId), onSuccess: replaceCache })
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
