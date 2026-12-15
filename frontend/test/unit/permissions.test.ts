import { describe, expect, it } from 'vitest'
import { hasUiPermission } from '../../app/utils/permissions'
import type { UserSession } from '../../app/types/auth'

const superAdmin: UserSession = {
  id: 1,
  name: 'Sample Super Admin',
  email: 'super-admin@example.com',
  roles: ['super_admin'],
  permissions: [],
  status: 'active',
  is_active: true
}

const admin: UserSession = {
  ...superAdmin,
  id: 2,
  name: 'Sample Admin',
  email: 'admin@example.com',
  roles: ['admin'],
  permissions: ['campaigns.view']
}

describe('hasUiPermission', () => {
  it('lets super admins use dashboard features without catalog permissions', () => {
    expect(hasUiPermission(superAdmin, 'campaigns.create')).toBe(true)
  })

  it('uses assigned permissions for non-super-admin users', () => {
    expect(hasUiPermission(admin, 'campaigns.view')).toBe(true)
    expect(hasUiPermission(admin, 'campaigns.create')).toBe(false)
  })

  it('denies access when there is no user session', () => {
    expect(hasUiPermission(null, 'campaigns.view')).toBe(false)
  })
})
