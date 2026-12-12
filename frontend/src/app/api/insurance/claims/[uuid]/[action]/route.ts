import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string; action: string }>
}

const claimActions = new Set(['validate', 'submit', 'acknowledge', 'adjudicate', 'resubmit', 'close', 'cancel'])

export async function POST(request: NextRequest, { params }: RouteContext) {
  const { uuid, action } = await params
  if (!claimActions.has(action)) {
    return NextResponse.json({ success: false, message: `Unsupported claim action: ${action}` }, { status: 404 })
  }
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/insurance/claims/${uuid}/${action}`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
