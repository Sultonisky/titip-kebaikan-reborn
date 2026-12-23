import type { UserSession } from '~/types/auth'

export interface PermissionCatalogEntry {
  name: string
  label: string
}

export interface PermissionCatalogGroup {
  key: string
  label: string
  icon: string
  permissions: PermissionCatalogEntry[]
}

const groupDetails: Record<string, { label: string, icon: string }> = {
  'users': { label: 'Pengguna', icon: 'i-lucide-users' },
  'users.permissions': { label: 'Hak Akses', icon: 'i-lucide-key-round' },
  'campaigns': { label: 'Kampanye', icon: 'i-lucide-heart-handshake' },
  'campaigns.ledger': { label: 'Keuangan Kampanye', icon: 'i-lucide-wallet' },
  'kotak_amal': { label: 'Kotak Amal', icon: 'i-lucide-store' },
  'donations': { label: 'Donasi', icon: 'i-lucide-hand-coins' },
  'donors': { label: 'Donatur', icon: 'i-lucide-users-round' },
  'galleries': { label: 'Galeri', icon: 'i-lucide-images' },
  'sponsorships': { label: 'Sponsorship', icon: 'i-lucide-handshake' },
  'lpya': { label: 'LPYA', icon: 'i-lucide-graduation-cap' }
}

const permissionLabels: Record<string, string> = {
  'users.view': 'Lihat daftar dan detail pengguna',
  'users.create': 'Tambah pengguna',
  'users.update': 'Ubah data pengguna',
  'users.update_status': 'Aktifkan atau nonaktifkan pengguna',
  'users.permissions.view': 'Lihat hak akses pengguna',
  'users.permissions.update': 'Atur hak akses pengguna',
  'campaigns.view': 'Lihat daftar dan detail kampanye',
  'campaigns.create': 'Tambah kampanye',
  'campaigns.update': 'Ubah kampanye',
  'campaigns.update_status': 'Aktifkan atau nonaktifkan kampanye',
  'campaigns.reactivate': 'Aktifkan kembali kampanye kedaluwarsa atau yang mencapai target',
  'campaigns.feature': 'Atur kampanye unggulan',
  'campaigns.ledger.view': 'Lihat catatan keuangan kampanye',
  'campaigns.ledger.create': 'Catat atau koreksi keuangan kampanye',
  'kotak_amal.view': 'Lihat mitra Kotak Amal',
  'kotak_amal.create': 'Tambah mitra Kotak Amal',
  'kotak_amal.update': 'Ubah mitra Kotak Amal',
  'kotak_amal.update_status': 'Aktifkan atau nonaktifkan mitra Kotak Amal',
  'donations.view': 'Lihat data donasi',
  'donations.export': 'Ekspor data donasi',
  'donors.view': 'Lihat data donatur',
  'donors.export': 'Ekspor data donatur',
  'galleries.view': 'Lihat galeri',
  'galleries.create': 'Tambah galeri',
  'galleries.update': 'Ubah galeri',
  'galleries.update_status': 'Aktifkan atau nonaktifkan galeri',
  'sponsorships.view': 'Lihat daftar dan detail sponsorship',
  'sponsorships.create': 'Tambah program sponsorship',
  'sponsorships.update': 'Ubah data program sponsorship',
  'sponsorships.update_status': 'Aktifkan atau nonaktifkan program sponsorship',
  'lpya.students.view': 'Lihat daftar dan detail murid LPYA',
  'lpya.students.create': 'Tambah murid LPYA',
  'lpya.students.update': 'Ubah data murid LPYA',
  'lpya.students.update_status': 'Aktifkan atau nonaktifkan murid LPYA',
  'lpya.saw.view': 'Lihat hasil perhitungan SAW LPYA',
  'lpya.saw.create': 'Input murid dan kriteria SAW manual',
  'lpya.saw.update': 'Hitung ulang nilai SAW LPYA'
}

export function hasUiPermission(user: UserSession | null, permission: string): boolean {
  return user !== null
    && (user.roles.includes('super_admin') || user.permissions.includes(permission))
}

export function groupPermissionCatalog(permissionNames: string[]): PermissionCatalogGroup[] {
  const groups = new Map<string, PermissionCatalogGroup>()

  for (const name of [...permissionNames].sort()) {
    const key = name.startsWith('users.permissions.')
      ? 'users.permissions'
      : name.startsWith('campaigns.ledger.')
        ? 'campaigns.ledger'
        : name.split('.')[0] || name
    const details = groupDetails[key] ?? {
      label: key
        .split(/[._-]/)
        .filter(Boolean)
        .map(part => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' '),
      icon: 'i-lucide-shield-check'
    }

    if (!groups.has(key)) {
      groups.set(key, {
        key,
        ...details,
        permissions: []
      })
    }

    groups.get(key)?.permissions.push({
      name,
      label: permissionLabels[name] ?? defaultPermissionLabel(name)
    })
  }

  return [...groups.values()]
}

function defaultPermissionLabel(name: string): string {
  const action = name.split('.').at(-1) ?? name
  const labels: Record<string, string> = {
    view: 'Lihat',
    create: 'Tambah',
    update: 'Ubah',
    delete: 'Hapus',
    restore: 'Pulihkan',
    export: 'Ekspor',
    import: 'Impor'
  }

  return labels[action] ?? 'Akses khusus'
}
