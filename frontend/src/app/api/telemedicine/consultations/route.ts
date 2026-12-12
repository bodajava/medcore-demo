import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

export async function GET(request: NextRequest) {
  const result = await proxyToLaravel('/telemedicine/consultations', forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
