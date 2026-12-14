export interface UserSession {
  id: number
  name: string
  email: string
  roles: string[]
  permissions: string[]
}

export interface ApiHealth {
  ok: boolean
  service: string
  version: string
}
