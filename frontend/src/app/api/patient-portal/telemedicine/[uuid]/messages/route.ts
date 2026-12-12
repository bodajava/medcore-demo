import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string }>
}

export async function GET(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const query = new URL(request.url).search
  const result = await proxyToLaravel(`/patient-portal/telemedicine/consultations/${uuid}/messages${query}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const result = await proxyToLaravel(`/patient-portal/telemedicine/consultations/${uuid}/messages`, {
    method: 'POST', body: await request.json(), ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
