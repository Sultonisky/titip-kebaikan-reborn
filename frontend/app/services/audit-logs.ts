import type { ApiResource } from '~/types/auth'
import type { AuditLogQuery, PaginatedAuditLogs } from '~/types/audit-logs'
import { apiFetch } from '~/services/api'

export function fetchAuditLogs(query: AuditLogQuery) {
  return apiFetch<PaginatedAuditLogs>('/audit-logs', {
    query: {
      page: query.page,
      per_page: query.per_page,
      search: query.search || undefined,
      log_name: query.log_name || undefined,
      event: query.event || undefined,
      causer_id: query.causer_id,
      date_from: query.date_from || undefined,
      date_to: query.date_to || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchAuditLogEvents(logName?: string) {
  return apiFetch<ApiResource<string[]>>('/audit-logs/events', {
    query: {
      log_name: logName || undefined
    }
  }).then(response => response.data)
}

export function fetchAuditLogNames() {
  return apiFetch<ApiResource<string[]>>('/audit-logs/log-names')
    .then(response => response.data)
}
