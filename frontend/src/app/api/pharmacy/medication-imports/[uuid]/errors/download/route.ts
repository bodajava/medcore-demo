import { NextRequest, NextResponse } from 'next/server'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { attachLaravelCookies, proxyToLaravel } from '@/lib/laravel-proxy'

export async function GET(request: NextRequest, { params }: { params: Promise<{ uuid: string }> }) {
  const { uuid } = await params
  if (IS_DEMO_MODE) {
    return new NextResponse('row_number,column_name,error_code,error_message\n', {
      status: 200,
      headers: {
        'Content-Type': 'text/csv; charset=UTF-8',
        'Content-Disposition': `attachment; filename="medication-import-errors-${uuid}.csv"`,
        'Cache-Control': 'no-store',
      },
    })
  }
  const auth = {
    cookies: request.headers.get('cookie') ?? '',
    headers: { Origin: request.headers.get('origin') ?? 'http://localhost:3000' },
  }
  const result = await proxyToLaravel(`/pharmacy/medication-imports/${uuid}/errors/download`, {
    ...auth,
    headers: { ...auth.headers, Accept: 'text/csv' },
  })

  if (result.status !== 200) {
    return attachLaravelCookies(NextResponse.json(result.data, { status: result.status }), result.setCookies)
  }

  const base = process.env.LARAVEL_API_URL ?? process.env.LARAVEL_INTERNAL_URL ?? 'http://laravel:8000/api/v1'
  const blob = await fetch(`${base}/pharmacy/medication-imports/${uuid}/errors/download`, {
    headers: { Cookie: auth.cookies, Accept: 'text/csv' },
  })
  const csv = await blob.text()

  return new NextResponse(csv, {
    status: 200,
    headers: {
      'Content-Type': 'text/csv; charset=UTF-8',
      'Content-Disposition': `attachment; filename="medication-import-errors-${uuid}.csv"`,
      'Cache-Control': 'no-store',
    },
  })
}
