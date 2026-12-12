/**
 * BFF proxy utility - forwards requests from Next.js API routes to the Laravel backend.
 * Runs server-side only, handling Sanctum session management.
 * When NEXT_PUBLIC_DEMO_MODE=true, routes directly to the centralized in-memory demo layer.
 */

import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { handleMedcoreDemoRequest } from '@/lib/demo/medcore-mock-router'

const LARAVEL_API = process.env.LARAVEL_API_URL ?? 'http://localhost:8080/api/v1'
const LARAVEL_BASE = process.env.LARAVEL_API_URL?.replace('/api/v1', '') ?? 'http://localhost:8080'
const LARAVEL_FRONTEND_ORIGIN = process.env.LARAVEL_FRONTEND_ORIGIN ?? 'http://localhost:3000'

interface ProxyOptions {
  method?: string
  body?: BodyInit | Record<string, unknown>
  headers?: Record<string, string>
  cookies?: string
  frontendOrigin?: string
}

export interface LaravelProxyResult {
  status: number
  data: unknown
  setCookies: string[]
}

export function getDemoFallback(path: string, method: string = 'GET', body?: unknown): LaravelProxyResult {
  const normalizedPath = path.startsWith('/') ? path : `/${path}`
  const res = handleMedcoreDemoRequest(normalizedPath, method, body)
  return {
    status: res.status,
    data: res.data,
    setCookies: [],
  }
}

export async function proxyToLaravel(path: string, options: ProxyOptions = {}): Promise<LaravelProxyResult> {
  if (IS_DEMO_MODE) {
    return getDemoFallback(path, options.method ?? 'GET', options.body)
  }

  const url = `${LARAVEL_API}${path}`
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData
  const headers: Record<string, string> = {
    'Accept': 'application/json',
    'Origin': options.frontendOrigin ?? LARAVEL_FRONTEND_ORIGIN,
    ...options.headers,
  }

  if (!isFormData) {
    headers['Content-Type'] = 'application/json'
  }

  if (options.cookies) {
    headers['Cookie'] = options.cookies
  }

  const init: RequestInit = {
    method: options.method ?? 'GET',
    headers,
  }
  if (options.body !== undefined) {
    init.body = isFormData ? (options.body as FormData) : JSON.stringify(options.body)
  }

  try {
    const response = await fetch(url, init)
    const data = await response.json().catch(() => null)

    return {
      status: response.status,
      data,
      setCookies: response.headers.getSetCookie(),
    }
  } catch {
    return {
      status: 500,
      data: { success: false, message: 'Backend unavailable' },
      setCookies: [],
    }
  }
}

export interface LaravelForward {
  cookies: string
  headers?: Record<string, string>
}

export function extractXsrfToken(cookieHeader: string): string {
  const match = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(cookieHeader)
  if (match === null) {
    return ''
  }

  return decodeURIComponent(match[1] ?? '')
}

export function forwardLaravelAuth(request: Request): LaravelForward {
  const cookies = request.headers.get('cookie') ?? ''
  const xsrf = request.headers.get('x-xsrf-token') ?? extractXsrfToken(cookies)
  const headers: Record<string, string> = { Origin: frontendOrigin(request) }
  if (xsrf !== '') {
    headers['X-XSRF-TOKEN'] = xsrf
  }

  return { cookies, headers }
}

export function frontendOrigin(request: Request): string {
  const forwarded = request.headers.get('origin') ?? request.headers.get('referer')
  if (forwarded !== null) {
    const host = forwarded.replace(/^https?:\/\//, '').split('/')[0]
    return `http://${host}`
  }

  return new URL(request.url).origin
}

export function attachLaravelCookies(response: Response, setCookies: string[]): Response {
  for (const setCookie of setCookies) {
    response.headers.append('Set-Cookie', setCookie)
  }

  return response
}

export interface LaravelLoginResult {
  status: number
  data: unknown
  setCookies: string[]
}

export async function laravelCsrf(): Promise<{
  cookies: string
  headers: Record<string, string>
  setCookies: string[]
}> {
  if (IS_DEMO_MODE) {
    return { cookies: '', headers: {}, setCookies: [] }
  }
  const response = await fetch(`${LARAVEL_BASE}/sanctum/csrf-cookie`, {
    method: 'GET',
    headers: { 'Accept': 'application/json' },
    cache: 'no-store',
  })
  const setCookies = response.headers.getSetCookie()
  const cookies = setCookies.map((cookie) => cookie.split(';')[0]).join('; ')

  return {
    cookies,
    headers: { 'X-XSRF-TOKEN': extractXsrfToken(cookies) },
    setCookies,
  }
}

export async function laravelLogin(email: string, password: string): Promise<LaravelLoginResult> {
  if (IS_DEMO_MODE) {
    return getDemoFallback('/auth/me', 'GET')
  }

  const csrf = await laravelCsrf()

  const result = await proxyToLaravel('/auth/login', {
    method: 'POST',
    body: { email, password },
    headers: csrf.headers,
    cookies: csrf.cookies,
  })

  return {
    status: result.status,
    data: result.data,
    setCookies: [...csrf.setCookies, ...result.setCookies],
  }
}
