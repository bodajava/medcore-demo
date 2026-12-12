import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ patientUuid: string }>
}

export async function GET(request: NextRequest, { params }: RouteContext) {
  const { patientUuid } = await params
  const result = await proxyToLaravel(`/insurance/patients/${patientUuid}/insurance-policies`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest, { params }: RouteContext) {
  const { patientUuid } = await params
  const body = await request.json()
  const result = await proxyToLaravel(`/insurance/patients/${patientUuid}/insurance-policies`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
