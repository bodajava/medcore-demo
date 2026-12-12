import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

type RouteContext = { params: Promise<{ uuid: string }> }

export async function POST(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/encounters/${uuid}/sign`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
