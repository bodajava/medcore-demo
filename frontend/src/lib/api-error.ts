export class ApiLaravelError extends Error {
  constructor(
    public status: number,
    message: string,
    public code?: string,
    public requestId?: string,
  ) {
    super(message)
    this.name = 'ApiLaravelError'
  }
}

export function extractApiError(json: unknown): string | undefined {
  if (json && typeof json === 'object' && 'error' in json) {
    const err = (json as { error?: { message?: unknown } }).error
    if (err && typeof err.message === 'string') {
      return err.message
    }
  }
  return undefined
}

export function extractApiErrorCode(json: unknown): string | undefined {
  if (json && typeof json === 'object' && 'error' in json) {
    const err = (json as { error?: { code?: unknown } }).error
    if (err && typeof err.code === 'string') {
      return err.code
    }
  }
  return undefined
}

export function laravelErrorFrom(json: unknown, status: number, requestId?: string): ApiLaravelError {
  const message = extractApiError(json) || `Request failed with status ${status}`
  return new ApiLaravelError(status, message, extractApiErrorCode(json), requestId)
}
