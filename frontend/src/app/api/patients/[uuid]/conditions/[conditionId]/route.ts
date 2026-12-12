import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

type RouteContext = { params: Promise<{ uuid: string; conditionId: string }> }

export async function PUT(request: NextRequest, context: RouteContext) {
  const { uuid, conditionId } = await context.params
  const body = await request.json()
  const result = await proxyToLaravel(`/patients/${uuid}/conditions/${conditionId}`, {
    method: 'PUT',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
