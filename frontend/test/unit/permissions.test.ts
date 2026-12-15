import { describe, expect, it } from 'vitest'
import { groupPermissionCatalog, hasUiPermission } from '../../app/utils/permissions'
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

describe('groupPermissionCatalog', () => {
  it('groups nested permission namespaces and keeps every catalog entry', () => {
    const groups = groupPermissionCatalog([
      'users.permissions.view',
      'campaigns.ledger.create',
      'users.permissions.update',
      'campaigns.ledger.view'
    ])

    expect(groups.map(group => group.key)).toEqual(['campaigns.ledger', 'users.permissions'])
    expect(groups.flatMap(group => group.permissions.map(permission => permission.name))).toEqual([
      'campaigns.ledger.create',
      'campaigns.ledger.view',
      'users.permissions.update',
      'users.permissions.view'
    ])
    expect(groups[0]?.label).toBe('Keuangan Kampanye')
    expect(groups[1]?.permissions[0]?.label).toBe('Atur hak akses pengguna')
  })

  it('keeps new catalog namespaces visible with a readable fallback label', () => {
    const groups = groupPermissionCatalog(['reports.export'])

    expect(groups[0]?.label).toBe('Reports')
    expect(groups[0]?.permissions[0]?.label).toBe('Ekspor')
  })
})
