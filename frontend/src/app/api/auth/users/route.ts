import { NextRequest, NextResponse } from 'next/server'
import { z } from 'zod'
import { attachLaravelCookies, forwardLaravelAuth, proxyToLaravel } from '@/lib/laravel-proxy'

const apiUserSchema = z.object({
  uuid: z.string(), name: z.string(), name_ar: z.string().nullable(), email: z.string(),
  phone: z.string().nullable(), status: z.string(), role: z.string(),
  last_login_at: z.string().nullable(), created_at: z.string().nullable(),
})

const listSchema = z.object({ success: z.boolean(), data: z.array(apiUserSchema) })

function legacyUser(user: z.infer<typeof apiUserSchema>) {
  return { id: user.uuid, name: user.name, nameAr: user.name_ar, email: user.email, phone: user.phone, role: user.role, status: user.status, lastLogin: user.last_login_at, createdAt: user.created_at }
}

function mutationUser(data: unknown, fallback: { name: string; email: string; role: string }) {
  const parsed = z.object({ data: z.object({ uuid: z.string(), name: z.string().optional(), email: z.string().optional(), role: z.string().optional(), status: z.string().optional() }) }).safeParse(data)
  if (!parsed.success) return null
  return { id: parsed.data.data.uuid, name: parsed.data.data.name ?? fallback.name, email: parsed.data.data.email ?? fallback.email, role: parsed.data.data.role ?? fallback.role, status: parsed.data.data.status ?? 'active' }
}

export async function GET(request: NextRequest) {
  const result = await proxyToLaravel('/users', forwardLaravelAuth(request))
  const parsed = listSchema.safeParse(result.data)
  const response = parsed.success
    ? NextResponse.json({ success: true, users: parsed.data.data.map(legacyUser), total: parsed.data.data.length }, { status: result.status })
    : NextResponse.json(result.data, { status: result.status })
  return attachLaravelCookies(response, result.setCookies)
}

export async function POST(request: NextRequest) {
  const raw: unknown = await request.json().catch(() => null)
  const body = z.object({ name: z.string(), nameAr: z.string().optional(), email: z.string(), phone: z.string().optional(), password: z.string(), role: z.string().optional(), specialty: z.string().optional(), licenseNumber: z.string().optional() }).parse(raw)
  const result = await proxyToLaravel('/users', { method: 'POST', body: { name: body.name, name_ar: body.nameAr, email: body.email, phone: body.phone, password: body.password, role: body.role ?? 'staff', specialty: body.specialty, license_number: body.licenseNumber }, ...forwardLaravelAuth(request) })
  const user = mutationUser(result.data, { name: body.name, email: body.email, role: body.role ?? 'staff' })
  return attachLaravelCookies(NextResponse.json(result.status === 201 && user ? { success: true, user } : result.data, { status: result.status }), result.setCookies)
}

export async function PUT(request: NextRequest) {
  const raw: unknown = await request.json().catch(() => null)
  const body = z.object({ id: z.string(), name: z.string().optional(), nameAr: z.string().optional(), email: z.string().optional(), phone: z.string().optional(), password: z.string().optional(), role: z.string().optional(), specialty: z.string().optional(), licenseNumber: z.string().optional() }).parse(raw)
  const result = await proxyToLaravel(`/users/${body.id}`, { method: 'PUT', body: { name: body.name, name_ar: body.nameAr, email: body.email, phone: body.phone, password: body.password, role: body.role, specialty: body.specialty, license_number: body.licenseNumber }, ...forwardLaravelAuth(request) })
  const user = mutationUser(result.data, { name: body.name ?? '', email: body.email ?? '', role: body.role ?? 'staff' })
  return attachLaravelCookies(NextResponse.json(result.status === 200 && user ? { success: true, user } : result.data, { status: result.status }), result.setCookies)
}

export async function DELETE(request: NextRequest) {
  const id = request.nextUrl.searchParams.get('id')
  if (!id) return NextResponse.json({ error: 'User id is required' }, { status: 400 })
  const result = await proxyToLaravel(`/users/${id}`, { method: 'DELETE', ...forwardLaravelAuth(request) })
  return attachLaravelCookies(NextResponse.json(result.status === 200 ? { success: true, message: 'User deleted' } : result.data, { status: result.status }), result.setCookies)
}
