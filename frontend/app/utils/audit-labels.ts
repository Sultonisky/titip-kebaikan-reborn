const LOG_NAME_LABELS: Record<string, string> = {
  auth: 'Autentikasi',
  users: 'Pengguna',
  campaigns: 'Kampanye',
  campaign_financials: 'Target kampanye',
  campaign_ledger: 'Ledger kampanye',
  default: 'Umum'
}

const EVENT_LABELS: Record<string, string> = {
  'login.succeeded': 'Login berhasil',
  'login.failed': 'Login gagal',
  'logout': 'Logout',
  'created': 'Dibuat',
  'updated': 'Diperbarui',
  'deleted': 'Dihapus',
  'restored': 'Dipulihkan',
  'permissions.updated': 'Hak akses diperbarui'
}

export function auditLogNameLabel(logName: string | null | undefined): string {
  if (!logName) return '—'
  return LOG_NAME_LABELS[logName] ?? logName
}

export function auditEventLabel(event: string | null | undefined): string {
  if (!event) return '—'
  return EVENT_LABELS[event] ?? event
}
