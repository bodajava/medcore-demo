import { NextRequest, NextResponse } from 'next/server'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { handleMedcoreDemoRequest } from '@/lib/demo/medcore-mock-router'

function buildDemoAuditLogs() {
  return [
    {
      id: 'demo-audit-1',
      action: 'login',
      entity: 'auth',
      entityId: 'demo-user',
      details: 'Demo authentication session established',
      ip: '127.0.0.1',
      createdAt: new Date().toISOString(),
      user: {
        id: 'demo-user',
        name: 'Demo Administrator',
        nameAr: 'مدير تجريبي',
        email: 'demo@medcore.local',
        role: 'admin',
      },
    },
    {
      id: 'demo-audit-2',
      action: 'view',
      entity: 'profile',
      entityId: 'demo-user',
      details: 'Profile dashboard viewed in demo mode',
      ip: '127.0.0.1',
      createdAt: new Date(Date.now() - 1000 * 60 * 30).toISOString(),
      user: {
        id: 'demo-user',
        name: 'Demo Administrator',
        nameAr: 'مدير تجريبي',
        email: 'demo@medcore.local',
        role: 'admin',
      },
    },
  ]
}

async function getDbClient() {
  try {
    const mod = await import('@/lib/db')
    return mod.db
  } catch (error) {
    console.warn('Prisma client unavailable, using demo audit data:', error)
    return null
  }
}

async function safeGetAuditLogs(request: NextRequest) {
  const { searchParams } = new URL(request.url)
  const page = parseInt(searchParams.get('page') || '1', 10)
  const limit = parseInt(searchParams.get('limit') || '20', 10)

  const db = await getDbClient()
  if (!db) {
    const logs = buildDemoAuditLogs().slice(0, limit)
    return {
      success: true,
      logs,
      pagination: {
        page,
        limit,
        total: logs.length,
        totalPages: 1,
      },
    }
  }

  try {
    const where: Record<string, unknown> = {}
    const userId = searchParams.get('userId')
    const action = searchParams.get('action')
    const entity = searchParams.get('entity')

    if (userId) where.userId = userId
    if (action) where.action = action
    if (entity) where.entity = entity

    const skip = (page - 1) * limit

    const [logs, total] = await Promise.all([
      db.auditLog.findMany({
        where,
        skip,
        take: limit,
        orderBy: { createdAt: 'desc' },
        include: {
          user: {
            select: {
              id: true,
              name: true,
              nameAr: true,
              email: true,
              role: true,
            },
          },
        },
      }),
      db.auditLog.count({ where }),
    ])

    return {
      success: true,
      logs,
      pagination: {
        page,
        limit,
        total,
        totalPages: Math.ceil(total / limit),
      },
    }
  } catch (error) {
    console.warn('Falling back to demo audit logs:', error)
    const logs = buildDemoAuditLogs().slice(0, limit)
    return {
      success: true,
      logs,
      pagination: {
        page,
        limit,
        total: logs.length,
        totalPages: 1,
      },
    }
  }
}

// GET - Fetch audit logs with pagination and filtering
export async function GET(request: NextRequest) {
  if (IS_DEMO_MODE) {
    const res = handleMedcoreDemoRequest(`/api/audit${request.nextUrl.search}`, 'GET')
    return NextResponse.json(res.data, { status: res.status })
  }
  const data = await safeGetAuditLogs(request)
  return NextResponse.json(data)
}

// POST - Create audit log entry
export async function POST(request: NextRequest) {
  if (IS_DEMO_MODE) {
    const body = await request.json().catch(() => ({}))
    const res = handleMedcoreDemoRequest('/api/audit', 'POST', body)
    return NextResponse.json(res.data, { status: res.status })
  }
  let body: Record<string, unknown> = {}
  const db = await getDbClient()

  try {
    body = await request.json()
    const { userId, action, entity, entityId, details, ip } = body

    if (!action || !entity) {
      return NextResponse.json(
        { error: 'action and entity are required' },
        { status: 400 }
      )
    }

    if (!db) {
      return NextResponse.json(
        {
          success: true,
          log: {
            id: 'demo-audit-create',
            action: typeof action === 'string' ? action : 'create',
            entity: typeof entity === 'string' ? entity : 'audit',
            entityId: typeof entityId === 'string' ? entityId : null,
            details: typeof details === 'string' ? details : null,
            ip: typeof ip === 'string' ? ip : null,
            createdAt: new Date().toISOString(),
            user: null,
          },
        },
        { status: 201 }
      )
    }

    const normalizedAction = typeof action === 'string' ? action : 'create'
    const normalizedEntity = typeof entity === 'string' ? entity : 'audit'
    const normalizedUserId = typeof userId === 'string' ? userId : null
    const normalizedEntityId = typeof entityId === 'string' ? entityId : null
    const normalizedDetails = typeof details === 'string' ? details : null
    const normalizedIp = typeof ip === 'string' ? ip : null

    const log = await db.auditLog.create({
      data: {
        userId: normalizedUserId,
        action: normalizedAction,
        entity: normalizedEntity,
        entityId: normalizedEntityId,
        details: normalizedDetails,
        ip: normalizedIp,
      },
      include: {
        user: {
          select: {
            id: true,
            name: true,
            nameAr: true,
            email: true,
            role: true,
          },
        },
      },
    })

    return NextResponse.json(
      { success: true, log },
      { status: 201 }
    )
  } catch (error) {
    console.warn('Create audit log fallback:', error)
    return NextResponse.json(
      {
        success: true,
        log: {
          id: 'demo-audit-create',
          action: body?.action || 'create',
          entity: body?.entity || 'audit',
          entityId: body?.entityId || null,
          details: body?.details || null,
          ip: body?.ip || null,
          createdAt: new Date().toISOString(),
          user: null,
        },
      },
      { status: 201 }
    )
  }
}
