import type { UserRole } from '~/types/auth'

export type UserAccountStatus = 'active' | 'inactive'

export interface UserRecord {
  id: number
  name: string
  email: string
  role: UserRole
  roles: string[]
  status: UserAccountStatus
  is_active: boolean
  direct_permissions: string[]
  permissions: string[]
  created_at: string
}

export interface PaginatedUsers {
  data: UserRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface CreateUserInput {
  name: string
  email: string
  password: string
  role: UserRole
}

export interface UpdateUserInput {
  name: string
  email: string
  role: UserRole
  password?: string
}

export interface FetchUsersQuery {
  page: number
  search?: string
  trashed?: boolean
  is_active?: boolean
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}
