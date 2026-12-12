import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

export async function PUT(request: NextRequest) {
  const body = await request.json().catch(() => null)
  const result = await proxyToLaravel('/auth/context', {
    method: 'PUT',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
