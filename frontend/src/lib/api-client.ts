/**
 * Shared API client that connects to the Next.js BFF layer.
 * The BFF proxies requests to the Laravel backend.
 * This is what the hooks/use-api.ts will use.
 */

export interface PaginatedResponse<T> {
  success?: boolean
  data: T[]
  meta?: {
    pagination?: {
      total: number
      per_page: number
      current_page: number
      last_page: number
    }
  }
}

export interface SingleResponse<T> {
  success?: boolean
  data: T
  meta?: {
    timestamp?: string
    requestId?: string
  }
}

class ApiClient {
  private basePath: string

  constructor(basePath: string = '/api') {
    this.basePath = basePath
  }

  private async request<T>(method: string, path: string, body?: Record<string, unknown>): Promise<T> {
    const url = `${this.basePath}${path}`

    const init: RequestInit = {
      method,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      credentials: 'include',
    }
    if (body !== undefined) {
      init.body = JSON.stringify(body)
    }

    const res = await fetch(url, init)

    if (!res.ok) {
      const errorBody = await res.json().catch(() => ({}))
      throw new ApiClientError(
        `Request failed: ${res.status} ${res.statusText}`,
        res.status,
        errorBody,
      )
    }

    return res.json()
  }

  async get<T>(path: string): Promise<T> {
    return this.request<T>('GET', path)
  }

  async post<T>(path: string, body?: Record<string, unknown>): Promise<T> {
    return this.request<T>('POST', path, body)
  }

  async put<T>(path: string, body?: Record<string, unknown>): Promise<T> {
    return this.request<T>('PUT', path, body)
  }

  async delete<T>(path: string): Promise<T> {
    return this.request<T>('DELETE', path)
  }
}

export class ApiClientError extends Error {
  constructor(
    message: string,
    public status: number,
    public body: Record<string, unknown>,
  ) {
    super(message)
    this.name = 'ApiClientError'
  }
}

export const apiClient = new ApiClient()
