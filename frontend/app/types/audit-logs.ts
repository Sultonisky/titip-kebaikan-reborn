export type AuditLogSortKey = 'number' | 'id' | 'log_name' | 'event' | 'description' | 'created_at'

export interface AuditLogCauser {
  id: number
  name: string | null
  email: string | null
}

export interface AuditLogChange {
  from: unknown
  to: unknown
}

export interface AuditLogRecord {
  id: number
  log_name: string | null
  event: string | null
  description: string
  action: string
  causer: AuditLogCauser | null
  subject_type: string | null
  subject_id: string | null
  subject_label: string | null
  changes: Record<string, AuditLogChange> | null
  properties: Record<string, unknown> | null
  created_at: string
}

export interface PaginatedAuditLogs {
  data: AuditLogRecord[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface AuditLogQuery {
  page: number
  per_page: number
  search?: string
  log_name?: string
  event?: string
  causer_id?: number
  date_from?: string
  date_to?: string
  sort_by?: AuditLogSortKey
  sort_direction?: 'asc' | 'desc'
}
