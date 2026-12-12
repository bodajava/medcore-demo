import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

export async function GET(request: NextRequest) {
  const query = request.nextUrl.searchParams.toString()
  const result = await proxyToLaravel(`/pharmacy/medication-imports${query ? `?${query}` : ''}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest) {
  const formData = await request.formData()
  const result = await proxyToLaravel('/pharmacy/medication-imports', {
    method: 'POST',
    body: formData,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
