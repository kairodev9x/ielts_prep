import { type SubmitEvent, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useRegister } from '@/features/auth/api/queries'
import {
  PASSWORD_MIN_LENGTH,
  type RegisterValues,
  validateRegister,
} from '@/features/auth/validation'
import { describeError, ValidationError } from '@/shared/api/errors'
import {
  type FormErrors,
  firstInvalidField,
  hasErrors,
  useFormState,
} from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'

const FIELD_ORDER = [
  'name',
  'email',
  'password',
  'passwordConfirmation',
] as const satisfies readonly (keyof RegisterValues)[]

/** Backend field name → form field. */
const SERVER_FIELDS: Record<string, keyof RegisterValues> = {
  name: 'name',
  email: 'email',
  password: 'password',
  password_confirmation: 'passwordConfirmation',
}

export const EMAIL_TAKEN_MESSAGE = 'Email này đã được đăng ký.'

interface RegisterFormProps {
  redirectTo: string
}

export function RegisterForm({ redirectTo }: RegisterFormProps) {
  const navigate = useNavigate()
  const registerMutation = useRegister()
  const { values, setField, errors, setErrors } = useFormState<RegisterValues>({
    name: '',
    email: '',
    password: '',
    passwordConfirmation: '',
  })
  const [formError, setFormError] = useState<string | null>(null)

  const nameRef = useRef<HTMLInputElement>(null)
  const emailRef = useRef<HTMLInputElement>(null)
  const passwordRef = useRef<HTMLInputElement>(null)
  const passwordConfirmationRef = useRef<HTMLInputElement>(null)

  function showFieldErrors(fieldErrors: FormErrors<RegisterValues>) {
    setErrors(fieldErrors)
    const fieldRefs = {
      name: nameRef,
      email: emailRef,
      password: passwordRef,
      passwordConfirmation: passwordConfirmationRef,
    }
    const field = firstInvalidField(FIELD_ORDER, fieldErrors)
    if (field !== undefined) fieldRefs[field].current?.focus()
  }

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setFormError(null)

    const validation = validateRegister(values)
    if (hasErrors(validation)) {
      showFieldErrors(validation)
      return
    }

    registerMutation.mutate(
      { ...values, name: values.name.trim(), email: values.email.trim() },
      {
        onSuccess: () => {
          void navigate(redirectTo, { replace: true })
        },
        onError: (error) => {
          const serverErrors = error instanceof ValidationError ? mapServerErrors(error) : {}
          if (hasErrors(serverErrors)) {
            showFieldErrors(serverErrors)
          } else {
            setFormError(describeError(error))
          }
        },
      },
    )
  }

  return (
    <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
      {formError !== null && <Alert variant="error">{formError}</Alert>}

      <TextField
        ref={nameRef}
        label="Họ tên"
        name="name"
        autoComplete="name"
        required
        value={values.name}
        error={errors.name}
        onChange={(event) => {
          setField('name', event.target.value)
        }}
      />

      <TextField
        ref={emailRef}
        label="Email"
        type="email"
        name="email"
        autoComplete="email"
        inputMode="email"
        required
        value={values.email}
        error={errors.email}
        onChange={(event) => {
          setField('email', event.target.value)
        }}
      />

      <TextField
        ref={passwordRef}
        label="Mật khẩu"
        type="password"
        name="password"
        autoComplete="new-password"
        required
        hint={`Ít nhất ${PASSWORD_MIN_LENGTH} ký tự.`}
        value={values.password}
        error={errors.password}
        onChange={(event) => {
          setField('password', event.target.value)
        }}
      />

      <TextField
        ref={passwordConfirmationRef}
        label="Nhập lại mật khẩu"
        type="password"
        name="password_confirmation"
        autoComplete="new-password"
        required
        value={values.passwordConfirmation}
        error={errors.passwordConfirmation}
        onChange={(event) => {
          setField('passwordConfirmation', event.target.value)
        }}
      />

      <Button type="submit" size="lg" fullWidth isLoading={registerMutation.isPending}>
        Tạo tài khoản
      </Button>
    </form>
  )
}

/**
 * Client validation already covers format rules, so a server error on email means it is taken.
 * Other server messages are shown as they come.
 */
function mapServerErrors(error: ValidationError): FormErrors<RegisterValues> {
  const mapped: FormErrors<RegisterValues> = {}
  for (const [serverField, field] of Object.entries(SERVER_FIELDS)) {
    const message = error.firstError(serverField)
    if (message !== undefined) {
      mapped[field] = field === 'email' ? EMAIL_TAKEN_MESSAGE : message
    }
  }
  return mapped
}
