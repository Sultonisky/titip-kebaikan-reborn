import type { ApiResource } from '~/types/auth'
import type {
  CreateUserInput,
  FetchUsersQuery,
  PaginatedUsers,
  UpdateUserInput,
  UserRecord
} from '~/types/users'
import { apiFetch } from '~/services/api'

export function fetchUsers(query: FetchUsersQuery) {
  return apiFetch<PaginatedUsers>('/users', {
    query: {
      page: query.page,
      is_active: query.is_active === undefined ? undefined : (query.is_active ? 1 : 0),
      search: query.search || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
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

export function updateUserStatus(id: number, isActive: boolean) {
  return apiFetch<ApiResource<UserRecord>>(`/users/${id}/status`, {
    method: 'PATCH',
    body: { is_active: isActive }
  }).then(response => response.data)
}
