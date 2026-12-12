import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { handleMedcoreDemoRequest } from './medcore-mock-router'

let installed = false

/**
 * Installs a single browser-side fetch interceptor for `/api/*` requests when
 * `NEXT_PUBLIC_DEMO_MODE=true`. Keeps all demo CRUD state in tab memory so
 * mutations work smoothly even on stateless Vercel deployments and reset on reload.
 */
export function installMedcoreDemoFetch(): void {
  if (!IS_DEMO_MODE || typeof window === 'undefined' || installed) {
    return
  }

  const nativeFetch = window.fetch.bind(window)
  installed = true

  window.fetch = async (input: RequestInfo | URL, init?: RequestInit): Promise<Response> => {
    const rawUrl = typeof input === 'string'
      ? input
      : input instanceof URL
        ? input.toString()
        : input.url

    let pathname = ''
    let fullPathWithQuery = ''
    try {
      const parsed = new URL(rawUrl, window.location.origin)
      if (parsed.origin !== window.location.origin || !parsed.pathname.startsWith('/api/')) {
        return nativeFetch(input, init)
      }
      pathname = parsed.pathname
      fullPathWithQuery = `${parsed.pathname}${parsed.search}`
    } catch {
      return nativeFetch(input, init)
    }

    const method = (init?.method ?? (input instanceof Request ? input.method : 'GET')).toUpperCase()

    let body: unknown = undefined
    const rawBody = init?.body
    if (typeof rawBody === 'string' && rawBody.trim().length > 0) {
      try {
        body = JSON.parse(rawBody)
      } catch {
        body = rawBody
      }
    } else if (rawBody instanceof FormData) {
      const obj: Record<string, unknown> = {}
      rawBody.forEach((v, k) => {
        obj[k] = v
      })
      body = obj
    }

    if (pathname === '/api' || pathname === '/api/') {
      return new Response(JSON.stringify({ message: 'MedCore Demo API' }), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
      })
    }

    const result = handleMedcoreDemoRequest(fullPathWithQuery, method, body)
    return new Response(JSON.stringify(result.data), {
      status: result.status,
      headers: { 'Content-Type': 'application/json' },
    })
  }
}
