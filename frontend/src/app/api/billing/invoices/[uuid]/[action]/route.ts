import { NextRequest, NextResponse } from 'next/server'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ uuid: string; action: string }>
}

const invoiceActions = new Set(['issue', 'cancel'])
const actionMethods: Record<string, string> = { issue: 'PUT', cancel: 'POST' }

export async function PUT(request: NextRequest, { params }: RouteContext) {
  return handle(request, params, 'PUT')
}

export async function POST(request: NextRequest, { params }: RouteContext) {
  return handle(request, params, 'POST')
}

async function handle(request: NextRequest, paramsPromise: RouteContext['params'], method: string) {
  const { uuid, action } = await paramsPromise
  if (!invoiceActions.has(action) || actionMethods[action] !== method) {
    return NextResponse.json({ success: false, message: `Unsupported invoice action: ${action}` }, { status: 404 })
  }
  const body = await request.json().catch(() => ({}))
  const result = await proxyToLaravel(`/billing/invoices/${uuid}/${action}`, {
    method,
    body,
    ...forwardLaravelAuth(request),
  })
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
