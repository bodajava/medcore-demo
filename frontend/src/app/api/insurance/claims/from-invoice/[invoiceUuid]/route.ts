import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ invoiceUuid: string }>
}

export async function POST(request: NextRequest, { params }: RouteContext) {
  const { invoiceUuid } = await params
  const result = await proxyToLaravel(`/insurance/claims/from-invoice/${invoiceUuid}`, {
    method: 'POST',
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
