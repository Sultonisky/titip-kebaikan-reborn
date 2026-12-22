import { apiFetch } from '~/services/api'
import type { ApiResource } from '~/types/auth'
import type {
  KotakAmalInput,
  KotakAmalQuery,
  KotakAmalRecord,
  PaginatedKotakAmal
} from '~/types/kotak-amal'

function kotakAmalFormData(input: KotakAmalInput): FormData {
  const formData = new FormData()
  formData.append('name', input.name)
  formData.append('address', input.address ?? '')
  formData.append('description', input.description)
  formData.append('is_active', input.is_active ? '1' : '0')

  if (input.image) {
    formData.append('image', input.image)
  }

  return formData
}

export function fetchKotakAmal(query: KotakAmalQuery) {
  return apiFetch<PaginatedKotakAmal>('/operator/kotak-amal', {
    query: {
      page: query.page,
      per_page: query.per_page,
      status: query.status,
      search: query.search || undefined,
      sort_by: query.sort_by,
      sort_direction: query.sort_direction
    }
  })
}

export function fetchKotakAmalPartner(id: number) {
  return apiFetch<ApiResource<KotakAmalRecord>>(`/operator/kotak-amal/${id}`)
    .then(response => response.data)
}

export function createKotakAmalPartner(input: KotakAmalInput) {
  return apiFetch<ApiResource<KotakAmalRecord>>('/operator/kotak-amal', {
    method: 'POST',
    body: kotakAmalFormData(input)
  }).then(response => response.data)
}

export function updateKotakAmalPartner(id: number, input: KotakAmalInput) {
  const formData = kotakAmalFormData(input)
  formData.append('_method', 'PUT')

  return apiFetch<ApiResource<KotakAmalRecord>>(`/operator/kotak-amal/${id}`, {
    method: 'POST',
    body: formData
  }).then(response => response.data)
}

export function deleteKotakAmalPartner(id: number) {
  return apiFetch<{ ok: boolean }>(`/operator/kotak-amal/${id}`, {
    method: 'DELETE'
  })
}

export function restoreKotakAmalPartner(id: number) {
  return apiFetch<ApiResource<KotakAmalRecord>>(`/operator/kotak-amal/${id}/restore`, {
    method: 'POST'
  }).then(response => response.data)
}
