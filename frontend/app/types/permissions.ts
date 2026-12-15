import type { UserRole } from '~/types/auth'

export interface PermissionTarget {
  id: number
  name: string
  email: string
  role: UserRole
}

export interface PermissionTargetsResponse {
  data: PermissionTarget[]
}

export interface UserPermissionSettings {
  direct_permissions: string[]
  permissions: string[]
}
