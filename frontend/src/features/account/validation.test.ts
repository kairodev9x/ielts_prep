import { describe, expect, it } from 'vitest'
import { validatePasswordChange, validateProfile } from '@/features/account/validation'

describe('validateProfile', () => {
	it('accepts a name and an email', () => {
		expect(validateProfile({ name: 'Do', email: 'do@example.com' })).toEqual({})
	})

	it('requires a name and a valid email', () => {
		expect(validateProfile({ name: ' ', email: 'nope' })).toEqual({
			name: 'Vui lòng nhập họ tên.',
			email: 'Email không hợp lệ.',
		})
	})
})

describe('validatePasswordChange', () => {
	const valid = {
		currentPassword: 'old-secret',
		password: 'new-secret',
		passwordConfirmation: 'new-secret',
	}

	it('accepts the current password and a confirmed new one', () => {
		expect(validatePasswordChange(valid)).toEqual({})
	})

	it('requires the current password', () => {
		expect(validatePasswordChange({ ...valid, currentPassword: '' })).toEqual({
			currentPassword: 'Vui lòng nhập mật khẩu hiện tại.',
		})
	})

	it('applies the registration rules to the new password', () => {
		expect(
			validatePasswordChange({ ...valid, password: 'short12', passwordConfirmation: 'other' }),
		).toEqual({
			password: 'Mật khẩu cần ít nhất 8 ký tự.',
			passwordConfirmation: 'Mật khẩu nhập lại không khớp.',
		})
	})
})
