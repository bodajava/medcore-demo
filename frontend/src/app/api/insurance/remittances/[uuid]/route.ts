import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string }>
}

export async function GET(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const result = await proxyToLaravel(`/insurance/remittances/${uuid}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest, context: RouteContext) {
  return claimAction(request, context, 'apply')
}

async function claimAction(request: NextRequest, { params }: RouteContext, action: string) {
  const { uuid } = await params
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/insurance/remittances/${uuid}/${action}`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
