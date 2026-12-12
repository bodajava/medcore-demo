import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

type RouteContext = { params: Promise<{ uuid: string }> }

export async function GET(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const result = await proxyToLaravel(`/patients/${uuid}/conditions`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const body = await request.json()
  const result = await proxyToLaravel(`/patients/${uuid}/conditions`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
