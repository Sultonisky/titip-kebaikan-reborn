export interface DashboardNavItem {
  label: string
  icon: string
  to: string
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
  }
]

/** Topbar page title from the current path. Extend with new dashboard routes. */
export function dashboardPageTitle(path: string): string {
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
