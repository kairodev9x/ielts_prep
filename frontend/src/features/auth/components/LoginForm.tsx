import { type SubmitEvent, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useLogin } from '@/features/auth/api/queries'
import { type LoginValues, validateLogin } from '@/features/auth/validation'
import { describeError, ValidationError } from '@/shared/api/errors'
import { firstInvalidField, hasErrors, useFormState } from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { TextField } from '@/shared/ui/TextField'

const FIELD_ORDER = ['email', 'password'] as const satisfies readonly (keyof LoginValues)[]

// SPEC US-01 AC2: never say which of the two fields was wrong.
export const INVALID_CREDENTIALS_MESSAGE = 'Email hoặc mật khẩu không đúng.'

interface LoginFormProps {
  /** Same-app path to open after a successful login (already sanitised). */
  redirectTo: string
}

export function LoginForm({ redirectTo }: LoginFormProps) {
  const navigate = useNavigate()
  const loginMutation = useLogin()
  const { values, setField, errors, setErrors } = useFormState<LoginValues>({
    email: '',
    password: '',
  })
  const [formError, setFormError] = useState<string | null>(null)

  const emailRef = useRef<HTMLInputElement>(null)
  const passwordRef = useRef<HTMLInputElement>(null)

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setFormError(null)

    const validation = validateLogin(values)
    if (hasErrors(validation)) {
      setErrors(validation)
      const fieldRefs = { email: emailRef, password: passwordRef }
      const field = firstInvalidField(FIELD_ORDER, validation)
      if (field !== undefined) fieldRefs[field].current?.focus()
      return
    }

    loginMutation.mutate(
      { email: values.email.trim(), password: values.password },
      {
        onSuccess: () => {
          void navigate(redirectTo, { replace: true })
        },
        onError: (error) => {
          setFormError(
            error instanceof ValidationError ? INVALID_CREDENTIALS_MESSAGE : describeError(error),
          )
        },
      },
    )
  }

  return (
    <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-5">
      {formError !== null && <Alert variant="error">{formError}</Alert>}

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
        autoComplete="current-password"
        required
        value={values.password}
        error={errors.password}
        onChange={(event) => {
          setField('password', event.target.value)
        }}
      />

      <Button type="submit" size="lg" fullWidth isLoading={loginMutation.isPending}>
        Đăng nhập
      </Button>
    </form>
  )
}
