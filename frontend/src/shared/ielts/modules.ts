import { type Module } from '@/types/api/generated'

export const MODULE_LABELS: Record<Module, string> = {
	academic: 'Academic',
	general_training: 'General Training',
}

/** The module picker of the import and blank-exam forms. */
export const MODULE_OPTIONS = [
	{ value: 'academic', label: MODULE_LABELS.academic },
	{ value: 'general_training', label: MODULE_LABELS.general_training },
] as const satisfies readonly { value: Module; label: string }[]
