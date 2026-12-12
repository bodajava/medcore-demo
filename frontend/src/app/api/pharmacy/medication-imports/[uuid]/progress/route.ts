import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

export async function GET(request: NextRequest, { params }: { params: Promise<{ uuid: string }> }) {
  const { uuid } = await params
  const result = await proxyToLaravel(`/pharmacy/medication-imports/${uuid}/progress`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
