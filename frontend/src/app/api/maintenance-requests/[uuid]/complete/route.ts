import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

export async function POST(request: NextRequest, { params }: { params: Promise<{ uuid: string }> }) {
  const { uuid } = await params
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/maintenance-requests/${uuid}/complete`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
