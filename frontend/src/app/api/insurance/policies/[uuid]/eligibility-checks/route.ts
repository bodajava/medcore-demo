import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string }>
}

export async function GET(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const result = await proxyToLaravel(`/insurance/policies/${uuid}/eligibility-checks`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
