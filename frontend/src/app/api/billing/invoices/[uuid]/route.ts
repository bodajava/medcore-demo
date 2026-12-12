import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string }>
}

export async function GET(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const result = await proxyToLaravel(`/billing/invoices/${uuid}`, forwardLaravelAuth(request))
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

export async function POST(request: NextRequest, context: RouteContext) {
  return invoiceAction(request, context, 'issue')
}

export async function PUT(request: NextRequest, { params }: RouteContext) {
  const { uuid } = await params
  const body = await request.json()
  const result = await proxyToLaravel(`/billing/invoices/${uuid}`, {
    method: 'PUT',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}

async function invoiceAction(request: NextRequest, { params }: RouteContext, action: string) {
  const { uuid } = await params
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/billing/invoices/${uuid}/${action}`, {
    method: 'POST',
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
