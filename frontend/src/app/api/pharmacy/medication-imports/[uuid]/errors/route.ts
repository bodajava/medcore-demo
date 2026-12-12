import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

export async function GET(request: NextRequest, { params }: { params: Promise<{ uuid: string }> }) {
  const { uuid } = await params
  const query = request.nextUrl.searchParams.toString()
  const result = await proxyToLaravel(
    `/pharmacy/medication-imports/${uuid}/errors${query ? `?${query}` : ''}`,
    forwardLaravelAuth(request),
  )
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
