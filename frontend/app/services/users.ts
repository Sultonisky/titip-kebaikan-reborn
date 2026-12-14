import type { ApiResource } from '~/types/auth'
import type {
  CreateUserInput,
  PaginatedUsers,
  UpdateUserInput,
  UserRecord
} from '~/types/users'
import { apiFetch } from '~/services/api'

export function fetchUsers(page: number, trashed: boolean, search: string) {
  return apiFetch<PaginatedUsers>('/users', {
    query: {
      page,
      trashed: trashed ? 1 : undefined,
      search: search || undefined
    }
  })
}

export function createUser(input: CreateUserInput) {
  return apiFetch<ApiResource<UserRecord>>('/users', {
    method: 'POST',
    body: input
  }).then(response => response.data)
}

export function updateUser(id: number, input: UpdateUserInput) {
  return apiFetch<ApiResource<UserRecord>>(`/users/${id}`, {
    method: 'PUT',
    body: input
  }).then(response => response.data)
}

export function deleteUser(id: number) {
  return apiFetch<{ ok: boolean }>(`/users/${id}`, {
    method: 'DELETE'
  })
}

export function restoreUser(id: number) {
  return apiFetch<ApiResource<UserRecord>>(`/users/${id}/restore`, {
    method: 'POST'
  }).then(response => response.data)
}
