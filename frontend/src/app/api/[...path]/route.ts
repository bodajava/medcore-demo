import { NextRequest, NextResponse } from 'next/server'
import {
  attachLaravelCookies,
  forwardLaravelAuth,
  proxyToLaravel,
} from '@/lib/laravel-proxy'

interface RouteContext {
  params: Promise<{ path: string[] }>
}

const INVOICE_ACTION_METHODS: Record<string, string> = {
  issue: 'PUT',
  cancel: 'POST',
}
const CLAIM_ACTIONS = new Set([
  'validate',
  'submit',
  'acknowledge',
  'adjudicate',
  'resubmit',
  'close',
  'cancel',
])
const POLICY_ACTIONS = new Set(['verify', 'deactivate', 'eligibility-checks'])
const PRE_AUTH_ACTIONS = new Set(['submit', 'decision', 'cancel'])
const REMITTANCE_ACTIONS = new Set(['apply', 'reverse'])

type TargetResolution =
  | { ok: true; targetPath: string; method: string }
  | { ok: false; status: number; message: string }

function resolveTarget(segments: string[], method: string): TargetResolution {
  const [s0, s1, s2, s3] = segments

  // /api/billing -> /billing/invoices
  if (segments.length === 1 && s0 === 'billing') {
    return { ok: true, targetPath: '/billing/invoices', method }
  }

  // /api/billing/invoices/:uuid (POST triggers issue)
  if (segments.length === 3 && s0 === 'billing' && s1 === 'invoices') {
    if (method === 'POST') {
      return { ok: true, targetPath: `/billing/invoices/${s2}/issue`, method: 'POST' }
    }
    return { ok: true, targetPath: `/billing/invoices/${s2}`, method }
  }

  // /api/billing/invoices/:uuid/:action
  if (segments.length === 4 && s0 === 'billing' && s1 === 'invoices' && s3) {
    if (INVOICE_ACTION_METHODS[s3] !== method) {
      return { ok: false, status: 404, message: `Unsupported invoice action: ${s3}` }
    }
    return { ok: true, targetPath: `/billing/invoices/${s2}/${s3}`, method }
  }

  // /api/insurance/claims/:uuid (POST triggers submit)
  if (segments.length === 3 && s0 === 'insurance' && s1 === 'claims') {
    if (method === 'POST') {
      return { ok: true, targetPath: `/insurance/claims/${s2}/submit`, method: 'POST' }
    }
    return { ok: true, targetPath: `/insurance/claims/${s2}`, method }
  }

  // /api/insurance/claims/:uuid/:action (exclude from-invoice/:invoiceUuid)
  if (
    segments.length === 4 &&
    s0 === 'insurance' &&
    s1 === 'claims' &&
    s2 !== 'from-invoice' &&
    s3 &&
    method === 'POST'
  ) {
    if (!CLAIM_ACTIONS.has(s3)) {
      return { ok: false, status: 404, message: `Unsupported claim action: ${s3}` }
    }
    return { ok: true, targetPath: `/insurance/claims/${s2}/${s3}`, method }
  }

  // /api/insurance/policies/:uuid/:action
  if (segments.length === 4 && s0 === 'insurance' && s1 === 'policies' && s3) {
    if (method === 'POST' && !POLICY_ACTIONS.has(s3)) {
      return { ok: false, status: 404, message: `Unsupported policy action: ${s3}` }
    }
    return { ok: true, targetPath: `/insurance/policies/${s2}/${s3}`, method }
  }

  // /api/insurance/pre-authorizations/:uuid/:action
  if (segments.length === 4 && s0 === 'insurance' && s1 === 'pre-authorizations' && s3) {
    if (method === 'POST' && !PRE_AUTH_ACTIONS.has(s3)) {
      return { ok: false, status: 404, message: `Unsupported pre-authorization action: ${s3}` }
    }
    return { ok: true, targetPath: `/insurance/pre-authorizations/${s2}/${s3}`, method }
  }

  // /api/insurance/remittances/:uuid (POST triggers apply)
  if (segments.length === 3 && s0 === 'insurance' && s1 === 'remittances') {
    if (method === 'POST') {
      return { ok: true, targetPath: `/insurance/remittances/${s2}/apply`, method: 'POST' }
    }
    return { ok: true, targetPath: `/insurance/remittances/${s2}`, method }
  }

  // /api/insurance/remittances/:uuid/:action
  if (segments.length === 4 && s0 === 'insurance' && s1 === 'remittances' && s3) {
    if (method === 'POST' && !REMITTANCE_ACTIONS.has(s3)) {
      return { ok: false, status: 404, message: `Unsupported remittance action: ${s3}` }
    }
    return { ok: true, targetPath: `/insurance/remittances/${s2}/${s3}`, method }
  }

  // /api/laboratory -> /laboratory/lab-orders
  if (segments.length === 1 && s0 === 'laboratory') {
    return { ok: true, targetPath: '/laboratory/lab-orders', method }
  }

  // /api/prescriptions -> /pharmacy/prescriptions
  if (segments.length === 1 && s0 === 'prescriptions') {
    return { ok: true, targetPath: '/pharmacy/prescriptions', method }
  }

  // /api/pharmacy/catalog (POST -> /pharmacy/catalog/activate)
  if (segments.length === 2 && s0 === 'pharmacy' && s1 === 'catalog' && method === 'POST') {
    return { ok: true, targetPath: '/pharmacy/catalog/activate', method }
  }

  // /api/patient-portal/telemedicine/:uuid -> /patient-portal/telemedicine/consultations/by-appointment/:uuid
  if (segments.length === 3 && s0 === 'patient-portal' && s1 === 'telemedicine') {
    return {
      ok: true,
      targetPath: `/patient-portal/telemedicine/consultations/by-appointment/${s2}`,
      method,
    }
  }

  // /api/patient-portal/telemedicine/:uuid/(messages|signals)
  if (
    segments.length === 4 &&
    s0 === 'patient-portal' &&
    s1 === 'telemedicine' &&
    (s3 === 'messages' || s3 === 'signals')
  ) {
    return {
      ok: true,
      targetPath: `/patient-portal/telemedicine/consultations/${s2}/${s3}`,
      method,
    }
  }

  // /api/telemedicine/consultations/:uuid/start -> /telemedicine/consultations/by-appointment/:uuid/start
  if (
    segments.length === 4 &&
    s0 === 'telemedicine' &&
    s1 === 'consultations' &&
    s3 === 'start'
  ) {
    return {
      ok: true,
      targetPath: `/telemedicine/consultations/by-appointment/${s2}/start`,
      method,
    }
  }

  return { ok: true, targetPath: `/${segments.join('/')}`, method }
}

async function handleProxy(request: NextRequest, { params }: RouteContext, method: string) {
  const { path } = await params
  const resolved = resolveTarget(path, method)
  if (!resolved.ok) {
    return NextResponse.json(
      { success: false, message: resolved.message },
      { status: resolved.status },
    )
  }

  const search = request.nextUrl.search
  const targetWithQuery = `${resolved.targetPath}${search}`
  const auth = forwardLaravelAuth(request)

  let body: BodyInit | Record<string, unknown> | undefined
  if (method !== 'GET' && method !== 'HEAD') {
    const contentType = request.headers.get('content-type') ?? ''
    if (contentType.includes('multipart/form-data')) {
      body = await request.formData()
    } else {
      const parsed = await request.json().catch(() => undefined)
      if (parsed !== undefined) {
        body = parsed as Record<string, unknown>
      }
    }
  }

  const result = await proxyToLaravel(targetWithQuery, {
    method: resolved.method,
    ...(body !== undefined ? { body } : {}),
    ...auth,
  })

  return attachLaravelCookies(
    NextResponse.json(result.data, { status: result.status }),
    result.setCookies,
  )
}

export async function GET(request: NextRequest, context: RouteContext) {
  return handleProxy(request, context, 'GET')
}

export async function POST(request: NextRequest, context: RouteContext) {
  return handleProxy(request, context, 'POST')
}

export async function PUT(request: NextRequest, context: RouteContext) {
  return handleProxy(request, context, 'PUT')
}

export async function PATCH(request: NextRequest, context: RouteContext) {
  return handleProxy(request, context, 'PATCH')
}

export async function DELETE(request: NextRequest, context: RouteContext) {
  return handleProxy(request, context, 'DELETE')
}
