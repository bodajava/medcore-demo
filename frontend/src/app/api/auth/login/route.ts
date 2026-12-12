import { NextRequest, NextResponse } from 'next/server'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { attachLaravelCookies, getDemoFallback, laravelLogin } from '@/lib/laravel-proxy'

export async function POST(request: NextRequest) {
  if (IS_DEMO_MODE) {
    const res = getDemoFallback('/auth/me', 'GET')
    return NextResponse.json(res.data, { status: res.status })
  }

  const body = await request.json().catch(() => ({}))
  const email = typeof body?.email === 'string' ? body.email : ''
  const password = typeof body?.password === 'string' ? body.password : ''

  if (email === '' || password === '') {
    return NextResponse.json(
      { error: 'Email and password are required' },
      { status: 400 }
    )
  }

  const result = await laravelLogin(email, password)
  return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
}
