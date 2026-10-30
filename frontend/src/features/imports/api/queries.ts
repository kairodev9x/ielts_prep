import { queryOptions, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
	deleteImport,
	fetchImports,
	retryImport,
	startImport,
	type StartImportInput,
} from '@/features/imports/api/importsApi'
import { isImportRunning } from '@/features/imports/importStatus'
import { queryKeys } from '@/shared/api/queryKeys'

/** SPEC US-11 AC2: poll while an import is still running, stop once none is. */
export const IMPORT_POLL_INTERVAL_MS = 3000

export const importsQuery = queryOptions({
	queryKey: queryKeys.imports,
	queryFn: fetchImports,
	refetchInterval: (query) =>
		query.state.data?.some(isImportRunning) === true ? IMPORT_POLL_INTERVAL_MS : false,
})

export function useImports() {
	return useQuery(importsQuery)
}

export function useStartImport() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (input: StartImportInput) => startImport(input),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: queryKeys.imports }),
	})
}

export function useRetryImport() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: number) => retryImport(id),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: queryKeys.imports }),
	})
}

export function useDeleteImport(id: number) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: () => deleteImport(id),
		onSuccess: () => queryClient.invalidateQueries({ queryKey: queryKeys.imports }),
	})
}
