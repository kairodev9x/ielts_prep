import { isRecord } from '@/shared/lib/guards'

export type FieldErrors = Readonly<Record<string, readonly string[]>>

/** The server answered with a non-2xx status. */
export class ApiError extends Error {
  readonly status: number
  readonly body: unknown

  constructor(status: number, message: string, body: unknown) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.body = body
  }
}

/** HTTP 422 from Laravel validation, with messages per field. */
export class ValidationError extends ApiError {
  readonly fieldErrors: FieldErrors

  constructor(message: string, fieldErrors: FieldErrors, body: unknown) {
    super(422, message, body)
    this.name = 'ValidationError'
    this.fieldErrors = fieldErrors
  }

  firstError(field: string): string | undefined {
    return this.fieldErrors[field]?.[0]
  }
}

/** The request never got an HTTP response (offline, server down, CORS). */
export class NetworkError extends Error {
  constructor(options?: ErrorOptions) {
    super('Network request failed', options)
    this.name = 'NetworkError'
  }
}

/** Generic Vietnamese message for errors a screen does not handle specifically. */
export function describeError(error: unknown): string {
  if (error instanceof NetworkError) {
    return 'Không kết nối được máy chủ. Kiểm tra mạng và thử lại.'
  }
  if (error instanceof ApiError) {
    const limited = readDomainError(error)
    if (limited?.code === 'ai_rate_limited') {
      const limit = limited.details['limit']
      const what = limited.details['kind'] === 'ai-import' ? 'lượt import' : 'lượt chấm bài'
      return typeof limit === 'number'
        ? `Bạn đã dùng hết ${String(limit)} ${what} của hôm nay. Vui lòng quay lại vào ngày mai.`
        : `Bạn đã dùng hết ${what} của hôm nay. Vui lòng quay lại vào ngày mai.`
    }
    if (error.status === 429) {
      return 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'
    }
    if (error.status === 419) {
      return 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'
    }
  }
  return 'Đã có lỗi xảy ra. Vui lòng thử lại.'
}

/** A business-rule violation: {"error": {"code", "message", "details"}} (CONVENTIONS §4). */
export interface DomainErrorBody {
  code: string
  message: string
  details: Readonly<Record<string, unknown>>
}

/** The business-rule violation behind an ApiError, if the server sent one. */
export function readDomainError(error: unknown): DomainErrorBody | undefined {
  if (!(error instanceof ApiError) || !isRecord(error.body)) {
    return undefined
  }
  const body = error.body['error']
  if (!isRecord(body) || typeof body['code'] !== 'string' || typeof body['message'] !== 'string') {
    return undefined
  }
  return {
    code: body['code'],
    message: body['message'],
    details: isRecord(body['details']) ? body['details'] : {},
  }
}
