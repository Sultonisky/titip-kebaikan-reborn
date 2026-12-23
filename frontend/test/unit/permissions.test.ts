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
  it('shows Kotak Amal permissions under a separate localized group', () => {
    const groups = groupPermissionCatalog([
      'kotak_amal.view',
      'kotak_amal.create',
      'kotak_amal.update',
      'kotak_amal.update_status'
    ])

    expect(groups).toHaveLength(1)
    expect(groups[0]).toMatchObject({
      key: 'kotak_amal',
      label: 'Kotak Amal',
      icon: 'i-lucide-store'
    })
    expect(groups[0]?.permissions.map(permission => permission.label)).toEqual([
      'Tambah mitra Kotak Amal',
      'Ubah mitra Kotak Amal',
      'Aktifkan atau nonaktifkan mitra Kotak Amal',
      'Lihat mitra Kotak Amal'
    ])
  })

  it('shows gallery permissions under the localized Gallery group', () => {
    const groups = groupPermissionCatalog([
      'galleries.view',
      'galleries.create',
      'galleries.update',
      'galleries.update_status'
    ])

    expect(groups).toHaveLength(1)
    expect(groups[0]).toMatchObject({
      key: 'galleries',
      label: 'Galeri',
      icon: 'i-lucide-images'
    })
    expect(groups[0]?.permissions.map(permission => permission.label)).toEqual([
      'Tambah galeri',
      'Ubah galeri',
      'Aktifkan atau nonaktifkan galeri',
      'Lihat galeri'
    ])
  })

  it('shows sponsorship permissions with relevant localized labels', () => {
    const groups = groupPermissionCatalog([
      'sponsorships.view',
      'sponsorships.create',
      'sponsorships.update',
      'sponsorships.update_status'
    ])

    expect(groups).toHaveLength(1)
    expect(groups[0]).toMatchObject({
      key: 'sponsorships',
      label: 'Sponsorship',
      icon: 'i-lucide-handshake'
    })
    expect(groups[0]?.permissions.map(permission => permission.label)).toEqual([
      'Tambah program sponsorship',
      'Ubah data program sponsorship',
      'Aktifkan atau nonaktifkan program sponsorship',
      'Lihat daftar dan detail sponsorship'
    ])
  })

  it('shows LPYA student and SAW permissions in one localized group', () => {
    const groups = groupPermissionCatalog([
      'lpya.students.view',
      'lpya.students.create',
      'lpya.students.update',
      'lpya.students.update_status',
      'lpya.saw.view',
      'lpya.saw.create',
      'lpya.saw.update'
    ])

    expect(groups).toHaveLength(1)
    expect(groups[0]?.key).toBe('lpya')
    expect(groups[0]?.label).toBe('LPYA')
  })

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
