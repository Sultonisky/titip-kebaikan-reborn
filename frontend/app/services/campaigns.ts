import type { ApiResource } from '~/types/auth'
import type {
  CampaignCategory,
  CampaignInput,
  CampaignQuery,
  CampaignRecord,
  PaginatedCampaigns
} from '~/types/campaigns'
import { apiFetch } from '~/services/api'

export function fetchCampaignCategories() {
  return apiFetch<ApiResource<CampaignCategory[]>>('/operator/campaign-categories')
    .then(response => response.data)
}

export function fetchCampaigns(query: CampaignQuery) {
  return apiFetch<PaginatedCampaigns>('/operator/campaigns', {
    query: {
      page: query.page,
      per_page: query.per_page,
      status: query.status,
      search: query.search || undefined,
      category_id: query.category_id
    }
  })
}

export function createCampaign(input: CampaignInput) {
  return apiFetch<ApiResource<CampaignRecord>>('/operator/campaigns', {
    method: 'POST',
    body: input
  }).then(response => response.data)
}

export function updateCampaign(id: number, input: CampaignInput) {
  return apiFetch<ApiResource<CampaignRecord>>(`/operator/campaigns/${id}`, {
    method: 'PUT',
    body: input
  }).then(response => response.data)
}

export function updateCampaignStatus(id: number, isActive: boolean) {
  return apiFetch<ApiResource<CampaignRecord>>(`/operator/campaigns/${id}/status`, {
    method: 'PATCH',
    body: { is_active: isActive }
  }).then(response => response.data)
}

export function updateCampaignFeatured(id: number, isFeatured: boolean) {
  return apiFetch<ApiResource<CampaignRecord>>(`/operator/campaigns/${id}/featured`, {
    method: 'PATCH',
    body: { is_featured: isFeatured }
  }).then(response => response.data)
}

export function deleteCampaign(id: number) {
  return apiFetch<{ ok: boolean }>(`/operator/campaigns/${id}`, {
    method: 'DELETE'
  })
}

export function restoreCampaign(id: number) {
  return apiFetch<ApiResource<CampaignRecord>>(`/operator/campaigns/${id}/restore`, {
    method: 'POST'
  }).then(response => response.data)
}

export function reactivateCampaign(id: number) {
  return apiFetch<ApiResource<CampaignRecord>>(`/operator/campaigns/${id}/reactivate`, {
    method: 'POST'
  }).then(response => response.data)
}
