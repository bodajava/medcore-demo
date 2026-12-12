import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

type RouteContext = { params: Promise<{ uuid: string }> }

export async function GET(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const result = await proxyToLaravel(`/appointments/${uuid}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function PUT(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const body = await request.json()
  const result = await proxyToLaravel(`/appointments/${uuid}`, {
    method: 'PUT',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function DELETE(request: NextRequest, context: RouteContext) {
  const { uuid } = await context.params
  const result = await proxyToLaravel(`/appointments/${uuid}`, {
    method: 'DELETE',
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
