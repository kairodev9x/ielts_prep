import { AccountSection } from '@/features/account/components/AccountSection'
import { DeleteAccountForm } from '@/features/account/components/DeleteAccountForm'
import { PasswordForm } from '@/features/account/components/PasswordForm'
import { ProfileForm } from '@/features/account/components/ProfileForm'
import { useCurrentLearner } from '@/features/auth/api/queries'

/** S-03 Tài khoản (SPEC US-02, US-04). RequireAuth has already loaded the learner. */
export function AccountPage() {
	const { data: learner } = useCurrentLearner()

	return (
		<div className="flex max-w-2xl flex-col gap-6">
			<title>Tài khoản · IELTS Prep</title>
			<h1 className="text-2xl font-semibold tracking-tight text-slate-900">Tài khoản</h1>

			{learner !== undefined && learner !== null && (
				<AccountSection title="Thông tin" description="Tên hiển thị và email dùng để đăng nhập.">
					<ProfileForm learner={learner} />
				</AccountSection>
			)}

			<AccountSection
				title="Đổi mật khẩu"
				description="Bạn vẫn ở trong phiên đăng nhập hiện tại sau khi đổi."
			>
				<PasswordForm />
			</AccountSection>

			<AccountSection
				title="Xoá tài khoản"
				description="Xoá hẳn tài khoản cùng mọi dữ liệu của bạn. Không khôi phục được."
			>
				<DeleteAccountForm />
			</AccountSection>
		</div>
	)
}
