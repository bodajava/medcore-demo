import { z } from 'zod'

// Permission Action & Map Schema
export const permissionActionSchema = z.enum(['read', 'write', 'delete', 'manage'])
export type PermissionAction = z.infer<typeof permissionActionSchema>

export const permissionMapSchema = z.record(z.string(), z.array(permissionActionSchema))
export type PermissionMap = z.infer<typeof permissionMapSchema>

export function parsePermissionMap(serialized: string): PermissionMap {
  try {
    const json = JSON.parse(serialized || '{}')
    const parsed = permissionMapSchema.safeParse(json)
    if (parsed.success) {
      return parsed.data
    }
  } catch {
    // Ignore JSON parse error
  }
  return {}
}

// Shared Role Schema & DTOs
export const roleListItemSchema = z.object({
  id: z.string(),
  name: z.string(),
  nameAr: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  permissions: z.string(),
  createdAt: z.string().datetime().optional(),
  updatedAt: z.string().datetime().optional(),
  _count: z
    .object({
      users: z.number(),
    })
    .optional(),
})

export type RoleListItem = z.infer<typeof roleListItemSchema>

export const rolesListSuccessSchema = z.object({
  success: z.literal(true),
  roles: z.array(roleListItemSchema),
  total: z.number(),
})

export type RolesListSuccessResponse = z.infer<typeof rolesListSuccessSchema>

export const createRoleRequestSchema = z.object({
  name: z.string().min(1),
  nameAr: z.string().optional(),
  description: z.string().optional(),
  permissions: z.string().optional(),
})

export type CreateRoleRequest = z.infer<typeof createRoleRequestSchema>

export const updateRoleRequestSchema = z.object({
  id: z.string().min(1),
  name: z.string().optional(),
  nameAr: z.string().optional(),
  description: z.string().optional(),
  permissions: z.string().optional(),
})

export type UpdateRoleRequest = z.infer<typeof updateRoleRequestSchema>

export const roleMutationSuccessSchema = z.object({
  success: z.literal(true),
  role: roleListItemSchema,
})

export type RoleMutationSuccessResponse = z.infer<typeof roleMutationSuccessSchema>

// Shared User Schema & DTOs
export const userListItemSchema = z.object({
  id: z.string(),
  email: z.string().email(),
  name: z.string(),
  nameAr: z.string().nullable().optional(),
  phone: z.string().nullable().optional(),
  avatar: z.string().nullable().optional(),
  role: z.string(),
  roleId: z.string().nullable().optional(),
  status: z.string(),
  lastLogin: z.string().datetime().nullable().optional(),
  preferences: z.string().optional(),
  createdAt: z.string().datetime().optional(),
  updatedAt: z.string().datetime().optional(),
  roleObj: roleListItemSchema.nullable().optional(),
})

export type UserListItem = z.infer<typeof userListItemSchema>

export const usersListSuccessSchema = z.object({
  success: z.literal(true),
  users: z.array(userListItemSchema),
  total: z.number(),
})

export type UsersListSuccessResponse = z.infer<typeof usersListSuccessSchema>

export const createUserRequestSchema = z.object({
  name: z.string().min(1),
  nameAr: z.string().optional(),
  email: z.string().email(),
  phone: z.string().optional(),
  password: z.string().min(1),
  role: z.string().optional(),
  roleId: z.string().optional(),
  status: z.string().optional(),
  specialty: z.string().optional(),
  licenseNumber: z.string().optional(),
})

export type CreateUserRequest = z.infer<typeof createUserRequestSchema>

export const updateUserRequestSchema = z.object({
  id: z.string().min(1),
  name: z.string().optional(),
  nameAr: z.string().optional(),
  email: z.string().email().optional(),
  phone: z.string().optional(),
  password: z.string().optional(),
  role: z.string().optional(),
  roleId: z.string().optional(),
  status: z.string().optional(),
  specialty: z.string().optional(),
  licenseNumber: z.string().optional(),
})

export type UpdateUserRequest = z.infer<typeof updateUserRequestSchema>

export const userMutationSuccessSchema = z.object({
  success: z.literal(true),
  user: userListItemSchema,
})

export type UserMutationSuccessResponse = z.infer<typeof userMutationSuccessSchema>

export const deleteSuccessSchema = z.object({
  success: z.literal(true),
  message: z.string(),
})

export type DeleteSuccessResponse = z.infer<typeof deleteSuccessSchema>

export const authApiErrorSchema = z.object({
  error: z.string(),
  details: z.string().optional(),
})

export type AuthApiErrorResponse = z.infer<typeof authApiErrorSchema>
