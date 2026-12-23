export interface DashboardNavItem {
  label: string
  icon: string
  to: string
  permission?: string
  children?: DashboardNavItem[]
}

/** Sidebar links for the operator dashboard. Extend when adding routes. */
export const dashboardNavItems: DashboardNavItem[] = [
  {
    label: 'Ringkasan',
    icon: 'i-lucide-layout-dashboard',
    to: '/dashboard'
  },
  {
    label: 'Pengguna',
    icon: 'i-lucide-users',
    to: '/dashboard/users'
  },
  {
    label: 'Hak Akses',
    icon: 'i-lucide-key-round',
    to: '/dashboard/permissions',
    permission: 'users.permissions.view'
  },
  {
    label: 'Kampanye',
    icon: 'i-lucide-heart-handshake',
    to: '/dashboard/campaigns'
  },
  {
    label: 'Kotak Amal',
    icon: 'i-lucide-store',
    to: '/dashboard/kotak-amal',
    permission: 'kotak_amal.view'
  },
  {
    label: 'Donasi',
    icon: 'i-lucide-hand-coins',
    to: '/dashboard/donations'
  },
  {
    label: 'Donatur',
    icon: 'i-lucide-users-round',
    to: '/dashboard/donors'
  },
  {
    label: 'Galeri',
    icon: 'i-lucide-images',
    to: '/dashboard/galleries',
    permission: 'galleries.view'
  },
  {
    label: 'Sponsorship',
    icon: 'i-lucide-handshake',
    to: '/dashboard/sponsorships',
    permission: 'sponsorships.view'
  },
  {
    label: 'LPYA',
    icon: 'i-lucide-graduation-cap',
    to: '/dashboard/lpya/students',
    children: [
      {
        label: 'Data Murid',
        icon: 'i-lucide-users',
        to: '/dashboard/lpya/students',
        permission: 'lpya.students.view'
      },
      {
        label: 'Perhitungan SAW',
        icon: 'i-lucide-calculator',
        to: '/dashboard/lpya/saw',
        permission: 'lpya.saw.view'
      }
    ]
  },
  {
    label: 'Audit Logs',
    icon: 'i-lucide-scroll-text',
    to: '/dashboard/audit-logs',
    permission: 'audit_logs.view'
  }
]

/** Topbar page title from the current path. Extend with new dashboard routes. */
export function dashboardPageTitle(path: string): string {
  if (path.startsWith('/dashboard/lpya/students')) {
    return 'LPYA - Data Murid'
  }
  if (path.startsWith('/dashboard/lpya/saw')) {
    return 'LPYA - Perhitungan SAW'
  }
  if (path.startsWith('/dashboard/lpya')) {
    return 'LPYA - Murid & SAW'
  }
  if (path.startsWith('/dashboard/audit-logs')) {
    return 'Audit Logs'
  }

  if (path.startsWith('/dashboard/galleries')) {
    return 'Galeri'
  }

  if (path.startsWith('/dashboard/sponsorships')) {
    return 'Sponsorship'
  }

  if (path.startsWith('/dashboard/kotak-amal')) {
    return 'Kotak Amal'
  }

  if (path.startsWith('/dashboard/permissions')) {
    return 'Manajemen Hak Akses'
  }

  if (path.startsWith('/dashboard/donations/')) {
    return 'Detail Donasi'
  }

  if (path.startsWith('/dashboard/donations')) {
    return 'Manajemen Donasi'
  }

  if (path.startsWith('/dashboard/donors/')) {
    return 'Detail Donatur'
  }

  if (path.startsWith('/dashboard/donors')) {
    return 'Manajemen Donatur'
  }

  if (path.startsWith('/dashboard/campaigns/')) {
    return 'Detail Kampanye'
  }

  if (path.startsWith('/dashboard/campaigns')) {
    return 'Manajemen Kampanye'
  }

  if (path.startsWith('/dashboard/users')) {
    return 'Manajemen Pengguna'
  }

  return 'Dashboard'
}

export function isDashboardNavActive(path: string, to: string): boolean {
  if (to === '/dashboard') {
    return path === '/dashboard'
  }

  return path === to || path.startsWith(`${to}/`)
}
