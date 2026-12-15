import type { UserSession } from '~/types/auth'

export function hasUiPermission(user: UserSession | null, permission: string): boolean {
  return user !== null
    && (user.roles.includes('super_admin') || user.permissions.includes(permission))
}
