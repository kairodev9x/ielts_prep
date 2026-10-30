import { type ReactNode, useEffect, useId, useRef } from 'react'
import { Button } from '@/shared/ui/Button'
import { type ButtonVariant } from '@/shared/ui/buttonStyles'

interface ConfirmDialogProps {
	open: boolean
	title: string
	children: ReactNode
	confirmLabel: string
	cancelLabel?: string
	/** `danger` for a step that cannot be undone. */
	confirmVariant?: ButtonVariant
	isConfirming?: boolean
	onConfirm: () => void
	onCancel: () => void
}

/**
 * A modal question on the native <dialog>: the browser traps focus, makes the page
 * behind inert and closes on Escape (reported as a cancel).
 */
export function ConfirmDialog({
	open,
	title,
	children,
	confirmLabel,
	cancelLabel = 'Huỷ',
	confirmVariant = 'primary',
	isConfirming = false,
	onConfirm,
	onCancel,
}: ConfirmDialogProps) {
	const dialogRef = useRef<HTMLDialogElement>(null)
	const titleId = useId()
	const bodyId = useId()

	useEffect(() => {
		const dialog = dialogRef.current
		if (dialog === null) return
		if (open && !dialog.open) dialog.showModal()
		if (!open && dialog.open) dialog.close()
	}, [open])

	return (
		<dialog
			ref={dialogRef}
			aria-labelledby={titleId}
			aria-describedby={bodyId}
			onCancel={(event) => {
				event.preventDefault()
				onCancel()
			}}
			className="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-6 shadow-xl backdrop:bg-slate-900/40"
		>
			<h2 id={titleId} className="text-lg font-semibold text-slate-900">
				{title}
			</h2>
			<div id={bodyId} className="mt-2 text-sm text-slate-600">
				{children}
			</div>
			<div className="mt-6 flex justify-end gap-3">
				<Button variant="secondary" onClick={onCancel} disabled={isConfirming}>
					{cancelLabel}
				</Button>
				<Button variant={confirmVariant} onClick={onConfirm} isLoading={isConfirming}>
					{confirmLabel}
				</Button>
			</div>
		</dialog>
	)
}
