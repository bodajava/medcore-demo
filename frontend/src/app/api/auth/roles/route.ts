import { NextResponse } from 'next/server'
import { IS_DEMO_MODE } from '@/lib/demo-mode'
import { handleMedcoreDemoRequest } from '@/lib/demo/medcore-mock-router'

function buildDemoRoles() {
  return [
    {
      id: 'demo-role-admin',
      name: 'admin',
      nameAr: 'مدير النظام',
      description: 'System administrator',
      permissions: '[]',
      createdAt: new Date().toISOString(),
      _count: { users: 1 },
    },
    {
      id: 'demo-role-doctor',
      name: 'doctor',
      nameAr: 'طبيب',
      description: 'Medical doctor',
      permissions: '[]',
      createdAt: new Date().toISOString(),
      _count: { users: 1 },
    },
    {
      id: 'demo-role-nurse',
      name: 'nurse',
      nameAr: 'ممرض',
      description: 'Nursing staff',
      permissions: '[]',
      createdAt: new Date().toISOString(),
      _count: { users: 1 },
    },
  ]
}

async function getRoleDb() {
  try {
    const mod = await import('@/lib/db')
    return mod.db
  } catch (error) {
    console.warn('Prisma roles client unavailable, using demo roles:', error)
    return null
  }
}

// GET - List all roles
export async function GET() {
  if (IS_DEMO_MODE) {
    const res = handleMedcoreDemoRequest('/api/auth/roles', 'GET')
    return NextResponse.json(res.data, { status: res.status })
  }
  const db = await getRoleDb()
  if (!db) {
    const roles = buildDemoRoles()
    return NextResponse.json({ success: true, roles, total: roles.length })
  }

  try {
    const roles = await db.role.findMany({
      orderBy: { createdAt: 'asc' },
      include: {
        _count: {
          select: { users: true },
        },
      },
    })

    return NextResponse.json({
      success: true,
      roles,
      total: roles.length,
    })
  } catch (error) {
    console.error('List roles error:', error)
    return NextResponse.json(
      { error: 'Failed to fetch roles', details: String(error) },
      { status: 500 }
    )
  }
}

// POST - Create new role
export async function POST(request: Request) {
  if (IS_DEMO_MODE) {
    const body = await request.json().catch(() => ({}))
    const res = handleMedcoreDemoRequest('/api/auth/roles', 'POST', body)
    return NextResponse.json(res.data, { status: res.status })
  }
  const db = await getRoleDb()
  if (!db) {
    const body = await request.json().catch(() => ({}))
    return NextResponse.json(
      {
        success: true,
        role: {
          id: 'demo-role-created',
          name: body.name || 'demo-role',
          nameAr: body.nameAr || null,
          description: body.description || null,
          permissions: body.permissions || '[]',
          createdAt: new Date().toISOString(),
        },
      },
      { status: 201 }
    )
  }

  try {
    const body = await request.json()
    const { name, nameAr, description, permissions } = body

    if (!name) {
      return NextResponse.json(
        { error: 'Role name is required' },
        { status: 400 }
      )
    }

    // Check if role already exists
    const existingRole = await db.role.findUnique({
      where: { name },
    })

    if (existingRole) {
      return NextResponse.json(
        { error: 'A role with this name already exists' },
        { status: 409 }
      )
    }

    const role = await db.role.create({
      data: {
        name,
        nameAr: nameAr || null,
        description: description || null,
        permissions: permissions || '[]',
      },
    })

    return NextResponse.json(
      { success: true, role },
      { status: 201 }
    )
  } catch (error) {
    console.error('Create role error:', error)
    return NextResponse.json(
      { error: 'Failed to create role', details: String(error) },
      { status: 500 }
    )
  }
}

// PUT - Update role
export async function PUT(request: Request) {
  if (IS_DEMO_MODE) {
    const body = await request.json().catch(() => ({}))
    const res = handleMedcoreDemoRequest('/api/auth/roles', 'PUT', body)
    return NextResponse.json(res.data, { status: res.status })
  }
  const db = await getRoleDb()
  if (!db) {
    const body = await request.json().catch(() => ({}))
    return NextResponse.json({
      success: true,
      role: {
        id: body.id || 'demo-role-updated',
        name: body.name || 'demo-role',
        nameAr: body.nameAr || null,
        description: body.description || null,
        permissions: body.permissions || '[]',
        createdAt: new Date().toISOString(),
      },
    })
  }

  try {
    const body = await request.json()
    const { id, ...updateData } = body

    if (!id) {
      return NextResponse.json(
        { error: 'Role id is required' },
        { status: 400 }
      )
    }

    // Check if role exists
    const existingRole = await db.role.findUnique({
      where: { id },
    })

    if (!existingRole) {
      return NextResponse.json(
        { error: 'Role not found' },
        { status: 404 }
      )
    }

    // If name is being updated, check for uniqueness
    if (updateData.name && updateData.name !== existingRole.name) {
      const nameTaken = await db.role.findUnique({
        where: { name: updateData.name },
      })
      if (nameTaken) {
        return NextResponse.json(
          { error: 'A role with this name already exists' },
          { status: 409 }
        )
      }
    }

    // Remove undefined fields
    const cleanData: Record<string, unknown> = {}
    for (const [key, value] of Object.entries(updateData)) {
      if (value !== undefined) {
        cleanData[key] = value
      }
    }

    const role = await db.role.update({
      where: { id },
      data: cleanData,
    })

    return NextResponse.json({
      success: true,
      role,
    })
  } catch (error) {
    console.error('Update role error:', error)
    return NextResponse.json(
      { error: 'Failed to update role', details: String(error) },
      { status: 500 }
    )
  }
}

// DELETE - Delete role (only if no users assigned)
export async function DELETE(request: Request) {
  if (IS_DEMO_MODE) {
    const { search } = new URL(request.url)
    const res = handleMedcoreDemoRequest(`/api/auth/roles${search}`, 'DELETE')
    return NextResponse.json(res.data, { status: res.status })
  }
  const db = await getRoleDb()
  if (!db) {
    return NextResponse.json({ success: true, message: 'Role deleted successfully' })
  }

  try {
    const { searchParams } = new URL(request.url)
    const roleId = searchParams.get('id')

    if (!roleId) {
      return NextResponse.json(
        { error: 'Role id is required' },
        { status: 400 }
      )
    }

    const existingRole = await db.role.findUnique({
      where: { id: roleId },
      include: {
        _count: {
          select: { users: true },
        },
      },
    })

    if (!existingRole) {
      return NextResponse.json(
        { error: 'Role not found' },
        { status: 404 }
      )
    }

    if (existingRole._count.users > 0) {
      return NextResponse.json(
        {
          error: 'Cannot delete role. There are users assigned to this role. Please reassign users before deleting.',
          userCount: existingRole._count.users,
        },
        { status: 409 }
      )
    }

    await db.role.delete({
      where: { id: roleId },
    })

    return NextResponse.json({
      success: true,
      message: 'Role deleted successfully',
    })
  } catch (error) {
    console.error('Delete role error:', error)
    return NextResponse.json(
      { error: 'Failed to delete role', details: String(error) },
      { status: 500 }
    )
  }
}
