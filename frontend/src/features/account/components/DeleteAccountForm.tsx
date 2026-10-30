import { type SubmitEvent, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useDeleteAccount } from '@/features/account/api/queries'
import { loginNoticePath } from '@/features/auth/loginNotice'
import { describeError, ValidationError } from '@/shared/api/errors'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'
import { TextField } from '@/shared/ui/TextField'

export const WRONG_PASSWORD_MESSAGE = 'Mật khẩu không đúng.'

/**
 * SPEC US-04: the password first, then a confirmation that spells out what is lost.
 * A wrong password closes the dialog and marks the field; nothing is deleted.
 */
export function DeleteAccountForm() {
	const navigate = useNavigate()
	const remove = useDeleteAccount()
	const [password, setPassword] = useState('')
	const [passwordError, setPasswordError] = useState<string | undefined>(undefined)
	const [formError, setFormError] = useState<string | null>(null)
	const [confirming, setConfirming] = useState(false)
	const passwordRef = useRef<HTMLInputElement>(null)

	function showPasswordError(message: string) {
		setPasswordError(message)
		passwordRef.current?.focus()
	}

	function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
		event.preventDefault()
		setFormError(null)

		if (password === '') {
			showPasswordError('Vui lòng nhập mật khẩu để xác nhận.')
			return
		}
		setConfirming(true)
	}

	function handleConfirm() {
		remove.mutate(password, {
			onSuccess: () => {
				void navigate(loginNoticePath('account-deleted'), { replace: true })
			},
			onError: (error) => {
				setConfirming(false)
				if (error instanceof ValidationError && error.firstError('password') !== undefined) {
					showPasswordError(WRONG_PASSWORD_MESSAGE)
				} else {
					setFormError(describeError(error))
				}
			},
		})
	}

	return (
		<form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
			{formError !== null && <Alert variant="error">{formError}</Alert>}

			<TextField
				ref={passwordRef}
				label="Mật khẩu hiện tại"
				type="password"
				name="password"
				autoComplete="current-password"
				required
				value={password}
				error={passwordError}
				onChange={(event) => {
					setPassword(event.target.value)
					setPasswordError(undefined)
				}}
			/>

			<div>
				<Button type="submit" variant="danger">
					Xoá tài khoản
				</Button>
			</div>

			<ConfirmDialog
				open={confirming}
				title="Xoá vĩnh viễn tài khoản?"
				confirmLabel="Xoá vĩnh viễn"
				confirmVariant="danger"
				isConfirming={remove.isPending}
				onConfirm={handleConfirm}
				onCancel={() => {
					setConfirming(false)
				}}
			>
				<p>Những dữ liệu sau sẽ bị xoá và không khôi phục được:</p>
				<ul className="mt-2 list-disc space-y-1 pl-5">
					<li>các đề trong thư viện, kể cả bản nháp;</li>
					<li>các lượt import và file PDF đã tải lên;</li>
					<li>bài làm Reading và bài viết Writing;</li>
					<li>thống kê, điểm yếu và gợi ý luyện tập.</li>
				</ul>
			</ConfirmDialog>
		</form>
	)
}
