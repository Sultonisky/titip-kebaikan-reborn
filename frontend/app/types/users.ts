import type { UserRole } from '~/types/auth'

export interface UserRecord {
  id: number
  name: string
  email: string
  role: UserRole
  roles: string[]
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
