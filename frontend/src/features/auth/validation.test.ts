import { describe, expect, it } from 'vitest'
import {
	validateForgotPassword,
	validateLogin,
	validateRegister,
	validateResetPassword,
} from '@/features/auth/validation'

describe('validateLogin', () => {
	it('requires email and password', () => {
		expect(validateLogin({ email: '', password: '' })).toEqual({
			email: 'Vui lòng nhập email.',
			password: 'Vui lòng nhập mật khẩu.',
		})
	})

	it('rejects a malformed email', () => {
		expect(validateLogin({ email: 'not-an-email', password: 'x' })).toEqual({
			email: 'Email không hợp lệ.',
		})
	})

	it('accepts valid input, ignoring surrounding spaces in the email', () => {
		expect(validateLogin({ email: '  do@example.com ', password: 'x' })).toEqual({})
	})
})

describe('validateRegister', () => {
	const valid = {
		name: 'Do',
		email: 'do@example.com',
		password: 'secret-pass',
		passwordConfirmation: 'secret-pass',
	}

	it('accepts valid input', () => {
		expect(validateRegister(valid)).toEqual({})
	})

	it('requires a non-blank name', () => {
		expect(validateRegister({ ...valid, name: '   ' }).name).toBe('Vui lòng nhập họ tên.')
	})

	it('limits the name to 255 characters', () => {
		expect(validateRegister({ ...valid, name: 'a'.repeat(256) }).name).toBe(
			'Họ tên tối đa 255 ký tự.',
		)
	})

	it('requires at least 8 characters for the password', () => {
		expect(
			validateRegister({ ...valid, password: '1234567', passwordConfirmation: '1234567' }).password,
		).toBe('Mật khẩu cần ít nhất 8 ký tự.')
		expect(
			validateRegister({ ...valid, password: '12345678', passwordConfirmation: '12345678' }),
		).toEqual({})
	})

	it('requires the confirmation to match', () => {
		expect(
			validateRegister({ ...valid, passwordConfirmation: 'different' }).passwordConfirmation,
		).toBe('Mật khẩu nhập lại không khớp.')
	})
})

describe('validateForgotPassword', () => {
	it('requires a valid email', () => {
		expect(validateForgotPassword({ email: '' })).toEqual({ email: 'Vui lòng nhập email.' })
		expect(validateForgotPassword({ email: ' do@example.com ' })).toEqual({})
	})
})

describe('validateResetPassword', () => {
	it('applies the registration rules to the new password', () => {
		expect(
			validateResetPassword({ password: 'new-secret', passwordConfirmation: 'new-secret' }),
		).toEqual({})
		expect(validateResetPassword({ password: 'short12', passwordConfirmation: '' })).toEqual({
			password: 'Mật khẩu cần ít nhất 8 ký tự.',
			passwordConfirmation: 'Vui lòng nhập lại mật khẩu.',
		})
	})
})
