import { useState } from 'react'
import { useDeleteImport } from '@/features/imports/api/queries'
import { describeError, readDomainError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'

interface DeleteImportButtonProps {
	importId: number
	title: string
}

function deleteErrorMessage(error: unknown): string {
	return readDomainError(error)?.code === 'import_not_deletable'
		? 'Import này không còn ở trạng thái lỗi nên không xoá được.'
		: describeError(error)
}

/** SPEC US-11 AC5: only on a failed import, and only once confirmed. */
export function DeleteImportButton({ importId, title }: DeleteImportButtonProps) {
	const remove = useDeleteImport(importId)
	const [open, setOpen] = useState(false)

	return (
		<>
			<Button
				variant="ghost"
				aria-label={`Xoá import ${title}`}
				onClick={() => {
					remove.reset()
					setOpen(true)
				}}
			>
				Xoá
			</Button>
			<ConfirmDialog
				open={open}
				title="Xoá lượt import này?"
				confirmLabel="Xoá"
				confirmVariant="danger"
				isConfirming={remove.isPending}
				onConfirm={() => {
					remove.mutate(undefined, {
						onSuccess: () => {
							setOpen(false)
						},
					})
				}}
				onCancel={() => {
					setOpen(false)
				}}
			>
				<p>
					“{title}” và file PDF đã tải lên sẽ bị xoá. Muốn import lại thì phải tải file lên lần nữa.
				</p>
				{remove.isError && (
					<Alert variant="error" className="mt-3">
						{deleteErrorMessage(remove.error)}
					</Alert>
				)}
			</ConfirmDialog>
		</>
	)
}
