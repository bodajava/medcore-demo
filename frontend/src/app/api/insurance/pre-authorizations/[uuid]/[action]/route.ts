import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string; action: string }>
}

const preAuthActions = new Set(['submit', 'decision', 'cancel'])

export async function POST(request: NextRequest, { params }: RouteContext) {
  const { uuid, action } = await params
  if (!preAuthActions.has(action)) {
    return NextResponse.json({ success: false, message: `Unsupported pre-authorization action: ${action}` }, { status: 404 })
  }
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/insurance/pre-authorizations/${uuid}/${action}`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
