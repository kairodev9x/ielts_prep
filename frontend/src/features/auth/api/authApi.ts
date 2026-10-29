import { apiRequest, unwrapData } from '@/shared/api/client'
import { ApiError } from '@/shared/api/errors'
import { isRecord } from '@/shared/lib/guards'
import { type Learner } from '@/types/api/learner'

export interface LoginInput {
	email: string
	password: string
}

export interface RegisterInput {
	name: string
	email: string
	password: string
	passwordConfirmation: string
}

/** The logged-in learner, or null for a guest. */
export async function fetchCurrentLearner(): Promise<Learner | null> {
	try {
		return parseLearner(unwrapData(await apiRequest('/api/me')))
	} catch (error) {
		if (error instanceof ApiError && error.status === 401) {
			return null
		}
		throw error
	}
}

export async function login(input: LoginInput): Promise<void> {
	await apiRequest('/api/login', { method: 'POST', body: input })
}

export async function register(input: RegisterInput): Promise<void> {
	await apiRequest('/api/register', {
		method: 'POST',
		body: {
			name: input.name,
			email: input.email,
			password: input.password,
			password_confirmation: input.passwordConfirmation,
		},
	})
}

export interface ResetPasswordInput {
	token: string
	email: string
	password: string
	passwordConfirmation: string
}

/** Answers the same whether or not the email has an account (SPEC US-03 AC1). */
export async function requestPasswordReset(email: string): Promise<void> {
	await apiRequest('/api/forgot-password', { method: 'POST', body: { email } })
}

export async function resetPassword(input: ResetPasswordInput): Promise<void> {
	await apiRequest('/api/reset-password', {
		method: 'POST',
		body: {
			token: input.token,
			email: input.email,
			password: input.password,
			password_confirmation: input.passwordConfirmation,
		},
	})
}

export async function logout(): Promise<void> {
	await apiRequest('/api/logout', { method: 'POST' })
}

function parseLearner(data: unknown): Learner {
	if (
		isRecord(data) &&
		typeof data['id'] === 'number' &&
		typeof data['name'] === 'string' &&
		typeof data['email'] === 'string'
	) {
		return { id: data['id'], name: data['name'], email: data['email'] }
	}
	throw new ApiError(200, 'Unexpected learner payload.', data)
}
