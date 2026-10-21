import { type FormErrors } from '@/shared/hooks/useFormState'

export const PASSWORD_MIN_LENGTH = 8

export interface LoginValues {
  email: string
  password: string
}

export interface RegisterValues {
  name: string
  email: string
  password: string
  passwordConfirmation: string
}

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

export function validateLogin(values: LoginValues): FormErrors<LoginValues> {
  const errors: FormErrors<LoginValues> = {}

  const email = emailError(values.email)
  if (email !== undefined) errors.email = email

  if (values.password === '') errors.password = 'Vui lòng nhập mật khẩu.'

  return errors
}

export function validateRegister(values: RegisterValues): FormErrors<RegisterValues> {
  const errors: FormErrors<RegisterValues> = {}

  if (values.name.trim() === '') {
    errors.name = 'Vui lòng nhập họ tên.'
  } else if (values.name.length > 255) {
    errors.name = 'Họ tên tối đa 255 ký tự.'
  }

  const email = emailError(values.email)
  if (email !== undefined) errors.email = email

  if (values.password === '') {
    errors.password = 'Vui lòng nhập mật khẩu.'
  } else if (values.password.length < PASSWORD_MIN_LENGTH) {
    errors.password = `Mật khẩu cần ít nhất ${PASSWORD_MIN_LENGTH} ký tự.`
  }

  if (values.passwordConfirmation === '') {
    errors.passwordConfirmation = 'Vui lòng nhập lại mật khẩu.'
  } else if (values.passwordConfirmation !== values.password) {
    errors.passwordConfirmation = 'Mật khẩu nhập lại không khớp.'
  }

  return errors
}

function emailError(email: string): string | undefined {
  if (email.trim() === '') return 'Vui lòng nhập email.'
  if (!EMAIL_PATTERN.test(email.trim())) return 'Email không hợp lệ.'
  return undefined
}
