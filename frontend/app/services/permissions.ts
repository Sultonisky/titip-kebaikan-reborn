import { apiFetch } from '~/services/api'
import type { ApiResource } from '~/types/auth'
import type { UserRecord } from '~/types/users'
import type { PermissionTargetsResponse, UserPermissionSettings } from '~/types/permissions'

export function fetchPermissionTargets() {
  return apiFetch<PermissionTargetsResponse>('/users/permission-targets')
    .then(response => response.data)
}

export function fetchUserPermissionSettings(userId: number) {
  return apiFetch<UserPermissionSettings>(`/users/${userId}/permissions`)
}

export function updateUserPermissions(userId: number, permissions: string[]) {
  return apiFetch<ApiResource<UserRecord>>(`/users/${userId}/permissions`, {
    method: 'PUT',
    body: { permissions }
  }).then(response => response.data)
}
