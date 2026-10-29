import { type ReactNode, useState } from 'react'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'

interface RemoveControlProps {
	/** The button's accessible name, e.g. "Xoá câu 5"; it shows as "Xoá". */
	label: string
	title: string
	/** What will be lost, shown in the confirmation. */
	children: ReactNode
	isRemoving: boolean
	error: string | null
	/** Called once confirmed; `close` shuts the dialog when the request is over. */
	onConfirm: (close: () => void) => void
}

/** SPEC US-12 AC7: removing part of a draft always asks first. */
export function RemoveControl({
	label,
	title,
	children,
	isRemoving,
	error,
	onConfirm,
}: RemoveControlProps) {
	const [open, setOpen] = useState(false)

	return (
		<div className="flex flex-col items-end gap-2">
			<Button
				variant="ghost"
				size="sm"
				aria-label={label}
				onClick={() => {
					setOpen(true)
				}}
			>
				Xoá
			</Button>
			{error !== null && <Alert variant="error">{error}</Alert>}
			<ConfirmDialog
				open={open}
				title={title}
				confirmLabel="Xoá"
				isConfirming={isRemoving}
				onConfirm={() => {
					onConfirm(() => {
						setOpen(false)
					})
				}}
				onCancel={() => {
					setOpen(false)
				}}
			>
				{children}
			</ConfirmDialog>
		</div>
	)
}
