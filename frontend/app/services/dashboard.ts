import type { DashboardSummary } from '~/types/dashboard'
import type { ApiResource } from '~/types/auth'
import { apiFetch } from '~/services/api'

export function fetchDashboardSummary() {
  return apiFetch<ApiResource<DashboardSummary>>('/dashboard/summary')
    .then(response => response.data)
}
