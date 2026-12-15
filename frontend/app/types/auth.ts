export interface UserSession {
  id: number
  name: string
  email: string
  roles: string[]
  permissions: string[]
  status: 'active' | 'inactive'
  is_active: boolean
}

export type UserRole = 'super_admin' | 'admin' | 'user'

export interface ApiResource<T> {
  data: T
}

export interface ApiHealth {
  ok: boolean
  service: string
  version: string
}
