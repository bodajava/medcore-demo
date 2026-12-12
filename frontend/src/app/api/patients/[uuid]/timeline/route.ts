import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

type RouteContext = { params: Promise<{ uuid: string }> }

export async function GET(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const search = new URL(request.url).search
  const result = await proxyToLaravel(`/patients/${uuid}/timeline${search}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
