import { apiFetch } from '~/services/api'
import type { ApiResource } from '~/types/auth'
import type {
  LpyaManualRow,
  LpyaStudent,
  PaginatedLpyaStudents,
  SawRow
} from '~/types/lpya'

export function fetchLpyaStudents(params: {
  page: number
  per_page: number
  status?: 'active' | 'inactive' | 'all'
  search?: string
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}) {
  return apiFetch<PaginatedLpyaStudents>('/operator/lpya/students', {
    query: {
      page: params.page,
      per_page: params.per_page,
      status: params.status === 'all' ? undefined : params.status,
      search: params.search || undefined,
      sort_by: params.sort_by,
      sort_direction: params.sort_direction
    }
  })
}

export function fetchLpyaStudent(id: number) {
  return apiFetch<ApiResource<LpyaStudent>>(`/operator/lpya/students/${id}`)
    .then(response => response.data)
}

export function updateLpyaStudent(id: number, input: {
  name: string
  gender: 'L' | 'P'
  nis: string | null
  jenjang: 'SD' | 'SMP' | 'SMA'
  kelas: number
  school_name: string | null
  academic_year: string
  is_active: boolean
}) {
  return apiFetch<ApiResource<LpyaStudent>>(`/operator/lpya/students/${id}`, {
    method: 'PUT',
    body: input
  }).then(response => response.data)
}

export function updateLpyaStudentStatus(id: number, isActive: boolean) {
  return apiFetch<ApiResource<LpyaStudent>>(`/operator/lpya/students/${id}/status`, {
    method: 'PATCH',
    body: { is_active: isActive }
  }).then(response => response.data)
}

export function fetchLpyaSaw(params: {
  academic_year?: string
  semester?: number
  page?: number
  per_page?: number
}) {
  return apiFetch<{ weights: Record<string, number>, extrema: Record<string, number>, rows: SawRow[] }>(
    '/operator/lpya/saw',
    { query: params }
  )
}

export function createLpyaManual(input: {
  academic_year: string
  semester: number
  rows: LpyaManualRow[]
}) {
  return apiFetch<{ ok: boolean, count: number }>('/operator/lpya/saw/manual', {
    method: 'POST',
    body: input
  })
}

export function recalculateLpyaSaw(params: { academic_year?: string, semester?: number }) {
  return apiFetch<{ ok: boolean, count: number }>('/operator/lpya/saw/recalculate', {
    method: 'POST',
    body: params
  })
}
